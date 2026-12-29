<?php

namespace App\Http\Controllers;

use App\Mail\AdminVacancyApplicationMail;
use App\Mail\VacancyResponseConfirmationMail;
use App\Mail\VacancyResponseMail;
use App\Support\SafeMail;
use App\Models\Vacancy;
use App\Models\VacancyResponse;
use App\Services\LocationGeocoder;
use App\Support\JobPostingSchema;
use App\Support\Localization;
use App\Support\LocalizedSlug;
use App\Support\PortalOptions;
use App\Support\RegistrationGuard;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Publieke vacaturebank, opgezet naar het overzicht van het student-inhuren-platform:
 * zoekbalk en zijbalkfilters met aantallen; elke kaart linkt naar de eigen vacaturepagina met het sollicitatieformulier.
 */
class PublicVacancyController extends Controller
{
    private const PER_PAGE = 25;

    /** Zoekstraal rond de gezochte plaats (keuzemenu in de zoekbalk); 0 = alleen de plaats zelf. */
    private const RADIUS_KM = 25;
    private const RADIUS_OPTIONS = [0, 10, 25, 50, 100];

    public function index(Request $request): View|RedirectResponse
    {
        return $this->redirectPlaceSearch($request) ?? $this->renderIndex($request);
    }

    public function specialism(Request $request, string $slug): View|RedirectResponse
    {
        if ($redirect = $this->redirectPlaceSearch($request)) {
            return $redirect;
        }

        // De slug is vertaald (/fr/emplois/climat); intern rekenen we met de Engelse slug.
        $english = LocalizedSlug::from('landings', $slug);
        if ($english === null) {
            // Engelse slug onder een andere taal (/fr/emplois/climate): door naar de vertaalde URL.
            abort_unless(isset(LocalizedSlug::landings()[$slug]), 404);

            return $this->redirectWithQuery($request, LocalizedSlug::landingUrl($slug));
        }
        $slug = $english;

        Localization::setAlternates(LocalizedSlug::landingAlternates($slug));

        if ($categoryLanding = PortalOptions::categoryLandingPages()[$slug] ?? null) {
            return $this->renderIndex($request, landingCategory: ['slug' => $slug] + $categoryLanding);
        }

        $specialism = collect(PortalOptions::SPECIALISMS)->first(fn (string $s) => Str::slug($s) === $slug);
        abort_if($specialism === null, 404);

        return $this->renderIndex($request, $specialism);
    }

    private function redirectWithQuery(Request $request, string $target): RedirectResponse
    {
        if ($request->getQueryString()) {
            $target .= '?'.$request->getQueryString();
        }

        return redirect()->to($target, 301);
    }

    /**
     * Detailpagina van één vacature, met JobPosting-structured data voor Google for Jobs.
     * Offline of verwijderde vacatures geven 410, zodat Google ze snel uit de resultaten haalt.
     */
    public function show(Request $request, string $slug): View|RedirectResponse|Response
    {
        $vacancy = Vacancy::query()
            ->find((int) Str::afterLast($slug, '-'));

        // Nog niet goedgekeurd of afgewezen: die pagina heeft nooit bestaan.
        abort_if($vacancy === null || in_array($vacancy->status, [Vacancy::STATUS_PENDING, Vacancy::STATUS_REJECTED], true), 404);

        if (! $vacancy->isPublished()) {
            return response()->view('vacancies.gone', [
                'vacancy' => $vacancy,
                'title' => __('Job no longer available').' | Sustainablejobs.be',
                'robots' => 'noindex, follow',
                'related' => $this->relatedVacancies($vacancy),
            ], 410);
        }

        // Titel gewijzigd of oude link: altijd door naar de actuele URL.
        if ($slug !== $vacancy->routeSlug()) {
            return redirect()->to($vacancy->publicUrl(), 301);
        }

        // De vacaturetekst wordt niet vertaald: geen hreflang, en de taal waarin hij geplaatst is als canonical.
        Localization::setAlternates(collect(Localization::available())
            ->mapWithKeys(fn (string $locale) => [$locale => $vacancy->publicUrl($locale)])
            ->all(), hreflang: false);

        $plainDescription = RichText::toPlainText($vacancy->description);

        return view('vacancies.show', [
            'vacancy' => $vacancy,
            'related' => $this->relatedVacancies($vacancy),
            'companyVacancyCount' => $this->companyVacancyCount($vacancy),
            'jobPostingSchema' => JobPostingSchema::for($vacancy),
            'title' => Str::limit($vacancy->location
                ? __(':title in :location at :company', ['title' => $vacancy->title, 'location' => $vacancy->location, 'company' => $vacancy->company_name])
                : __(':title at :company', ['title' => $vacancy->title, 'company' => $vacancy->company_name]), 70, '…').' | Sustainablejobs.be',
            'metaDescription' => $plainDescription !== ''
                ? $plainDescription
                : __('Job: :title at :company. Apply directly via Sustainablejobs.be.', ['title' => $vacancy->title, 'company' => $vacancy->company_name]),
            'canonical' => $vacancy->canonicalUrl(),
            'ogType' => 'article',
            'ogImage' => $vacancy->logoUrl() ? url($vacancy->logoUrl()) : null,
        ]);
    }

    public function respond(Request $request, Vacancy $vacancy): RedirectResponse
    {
        abort_unless(Vacancy::query()->published()->whereKey($vacancy->id)->exists(), 404);

        // Solliciteren gebeurt op de vacaturepagina; daar terug, bij het formulier.
        $anchor = $vacancy->publicUrl().'#apply';
        $sent = __('Your application has been sent. You will receive a confirmation by email.');

        // Bots krijgen dezelfde bevestiging als mensen, zodat ze niet leren wat er misging.
        if (RegistrationGuard::isBot($request, [$request->input('first_name'), $request->input('last_name')], (string) $request->input('message'))) {
            Log::info('Sollicitatie als spam geweigerd', ['ip' => $request->ip(), 'vacancy' => $vacancy->id]);

            return redirect($anchor)->with('apply_status', $sent);
        }

        // Bij een fout terug naar de juiste kaart, zodat die open staat met de ingevulde gegevens.
        $validator = Validator::make($request->all(), [
            'message' => ['required', 'string', 'min:20', 'max:5000'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+()\-\s]{8,}$/'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ], [
            'message.required' => __('Please write a short motivation with your application.'),
            'message.min' => __('Please write at least 20 characters about why you are interested.'),
            'first_name.required' => __('Please enter your first name.'),
            'last_name.required' => __('Please enter your last name.'),
            'email.required' => __('Please enter your email address.'),
            'email.email' => __('Please enter a valid email address.'),
            'phone.required' => __('Please enter your phone number.'),
            'phone.regex' => __('Please enter a valid phone number.'),
            'cv.mimes' => __('Please upload your CV as a PDF or Word file.'),
            'cv.max' => __('Your CV may be no larger than 5 MB.'),
        ]);

        // Een fout antwoord kan ook een mens zijn: dan een melding en een nieuwe som, met de ingevulde gegevens erbij.
        $validator->after(function ($validator) use ($request): void {
            if (! RegistrationGuard::mathAnswerIsCorrect($request)) {
                $validator->errors()->add(RegistrationGuard::MATH_FIELD, __('That answer is not right. Please try again.'));
            }
        });

        if ($validator->fails()) {
            return redirect($anchor)
                ->withErrors($validator)
                ->withInput($request->except('cv') + ['vacancy_id' => $vacancy->id]);
        }

        $validated = $validator->validated();
        $email = Str::lower($validated['email']);

        // Zelfde melding als bij een nieuwe sollicitatie: verklapt niet wie er al gesolliciteerd heeft.
        if ($vacancy->responses()->where('email', $email)->exists()) {
            return redirect($anchor)->with('apply_status', $sent);
        }

        $cv = $request->file('cv');
        $application = $vacancy->responses()->create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $email,
            'phone' => $validated['phone'],
            'message' => $validated['message'],
            'cv_path' => $cv?->store('applications', config('filesystems.private_disk')),
            'cv_original_name' => $cv?->getClientOriginalName(),
        ]);

        $this->notifyApplication($application);

        return redirect($anchor)->with('apply_status', $sent);
    }

    private function companyVacancyCount(Vacancy $vacancy): int
    {
        return Vacancy::query()->published()->where('company_name', $vacancy->company_name)->count();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Vacancy>
     */
    private function relatedVacancies(Vacancy $vacancy)
    {
        return Vacancy::query()
            ->published()
            ->whereKeyNot($vacancy->id)
            ->orderByRaw('case when specialism = ? then 0 else 1 end', [(string) $vacancy->specialism])
            ->orderByRaw('coalesce(published_at, created_at) desc')
            ->limit(4)
            ->get();
    }

    /**
     * Id's van gepubliceerde vacatures binnen $radius km van de gezochte plaats; null als de plaats niet te vinden is.
     *
     * @return list<int>|null
     */
    private function vacancyIdsNear(string $location, int $radius): ?array
    {
        $center = app(LocationGeocoder::class)->geocode($location);
        if ($center === null) {
            return null;
        }

        // Eerst grof op een vierkant rond het middelpunt (gebruikt de index), daarna precies op afstand.
        $latDelta = $radius / 111;
        $lngDelta = $radius / (111 * max(cos(deg2rad($center['lat'])), 0.01));

        return Vacancy::query()
            ->published()
            ->whereBetween('latitude', [$center['lat'] - $latDelta, $center['lat'] + $latDelta])
            ->whereBetween('longitude', [$center['lng'] - $lngDelta, $center['lng'] + $lngDelta])
            ->get(['id', 'latitude', 'longitude'])
            ->filter(fn (Vacancy $v) => LocationGeocoder::distanceKm($center['lat'], $center['lng'], $v->latitude, $v->longitude) <= $radius)
            ->pluck('id')
            ->all();
    }

    /**
     * Staat er alleen een plaatsnaam in het functieveld ("Rotterdam") en is het plaatsveld leeg, dan zet de
     * zoekopdracht die plaats in het plaatsveld, zodat ook vacatures in de omgeving meekomen.
     */
    private function redirectPlaceSearch(Request $request): ?RedirectResponse
    {
        $search = trim((string) $request->query('si_search', ''));

        if ($search === '' || trim((string) $request->query('si_location', '')) !== '') {
            return null;
        }

        $knownLocations = Vacancy::query()->published()->whereNotNull('location')->distinct()->pluck('location');
        if (! app(LocationGeocoder::class)->isPlaceName($search, $knownLocations)) {
            return null;
        }

        $query = ['si_location' => $search] + Arr::except($request->query(), ['si_search', 'si_location', 'page']);

        return redirect()->to($request->url().'?'.http_build_query($query));
    }

    /** @param  array{slug: string, title: string, category?: string}|null  $landingCategory */
    private function renderIndex(Request $request, ?string $landingSpecialism = null, ?array $landingCategory = null): View
    {
        $search = trim((string) $request->query('si_search', ''));
        $location = trim((string) $request->query('si_location', ''));
        $radius = $request->filled('si_radius') && in_array((int) $request->query('si_radius'), self::RADIUS_OPTIONS, true)
            ? (int) $request->query('si_radius')
            : self::RADIUS_KM;
        $nearbyIds = $location !== '' && $radius > 0 ? $this->vacancyIdsNear($location, $radius) : null;
        $locationLike = '%'.$location.'%';
        $categoriesSelected = $landingCategory === null
            ? $this->selectedValues($request, 'si_categorie', array_keys(PortalOptions::CATEGORIES))
            : [];
        $specialismsSelected = collect($categoriesSelected)
            ->flatMap(fn (string $category) => PortalOptions::CATEGORIES[$category])
            ->merge($landingCategory ? PortalOptions::specialismsForLanding($landingCategory) : [])
            ->unique()
            ->all();
        $typesSelected = $this->selectedValues($request, 'si_type', PortalOptions::EMPLOYMENT_TYPES);
        // Alleen skills die op een gepubliceerde vacature staan, bestaan als filteroptie.
        $skillCounts = Vacancy::publishedSkillCounts();
        $skillsSelected = $this->selectedValues($request, 'si_skill', array_keys($skillCounts));

        $vacancies = Vacancy::query()
            ->published()
            ->when($search !== '', function (Builder $q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function (Builder $sub) use ($like) {
                    $sub->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('specialism', 'like', $like)
                        ->orWhere('skills', 'like', $like)
                        ->orWhere('location', 'like', $like)
                        ->orWhere('company_name', 'like', $like);
                });
            })
            // Letterlijke match op de locatie, plus vacatures binnen de straal als de plaats te vinden is.
            ->when($location !== '', fn (Builder $q) => $q->where(fn (Builder $sub) => $sub
                ->where('location', 'like', $locationLike)
                ->when($nearbyIds, fn (Builder $near) => $near->orWhereIn('id', $nearbyIds))))
            ->when($specialismsSelected !== [], fn (Builder $q) => $q->whereIn('specialism', $specialismsSelected))
            ->when($skillsSelected !== [], fn (Builder $q) => $q->where(function (Builder $sub) use ($skillsSelected) {
                foreach ($skillsSelected as $skill) {
                    $sub->orWhereJsonContains('skills', $skill);
                }
            }))
            ->when($typesSelected !== [], fn (Builder $q) => $q->where(function (Builder $sub) use ($typesSelected) {
                foreach ($typesSelected as $type) {
                    $sub->orWhereJsonContains('employment_types', $type);
                }
            }))
            ->when($landingSpecialism !== null, fn (Builder $q) => $q->where('specialism', $landingSpecialism))
            // Vacatures in de gezochte plaats zelf eerst, daarna die in de omgeving.
            ->when($nearbyIds, fn (Builder $q) => $q->orderByRaw('case when location like ? then 0 else 1 end', [$locationLike]))
            ->orderByRaw('coalesce(published_at, created_at) desc')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $hasFilters = $search !== '' || $location !== '' || $categoriesSelected !== [] || $typesSelected !== [] || $skillsSelected !== [];

        // Vertaalde naam van de landingspagina ("Climat"), voor koppen, titel en meta description.
        $landingTitle = ($landingKey = $landingCategory['title'] ?? $landingSpecialism) !== null
            ? __($landingKey)
            : null;
        $listingRoute = match (true) {
            $landingCategory !== null => LocalizedSlug::landingUrl($landingCategory['slug']),
            $landingSpecialism !== null => LocalizedSlug::landingUrl(Str::slug($landingSpecialism)),
            default => Localization::route('home'),
        };

        $pageTitle = $landingTitle !== null
            ? __(':title jobs', ['title' => $landingTitle])
            : __('Sustainability jobs');

        return view('welcome', [
            'vacancies' => $vacancies,
            'search' => $search,
            'location' => $location,
            'radius' => $radius,
            'radiusOptions' => self::RADIUS_OPTIONS,
            'selected' => ['si_categorie' => $categoriesSelected, 'si_type' => $typesSelected, 'si_skill' => $skillsSelected],
            'specialisms' => PortalOptions::SPECIALISMS,
            'categories' => array_keys(PortalOptions::CATEGORIES),
            'types' => PortalOptions::EMPLOYMENT_TYPES,
            'categoryCounts' => $this->categoryCounts(),
            'typeCounts' => $this->employmentTypeCounts(),
            'skillCounts' => $skillCounts,
            'landingSpecialism' => $landingSpecialism,
            'landingCategory' => $landingCategory,
            'landingTitle' => $landingTitle,
            'listingRoute' => $listingRoute,
            'pageTitle' => $pageTitle,
            'title' => $landingTitle !== null
                ? __(':title Jobs', ['title' => $landingTitle]).' | Sustainablejobs.be'
                : __('Sustainability Jobs in Belgium').' | Sustainablejobs.be',
            'metaDescription' => $landingTitle !== null
                ? $this->landingMetaDescription($landingTitle)
                : __('View all sustainability jobs in Belgium, from renewable energy to circular economy, and apply directly.'),
            // Filters en zoektermen leveren dunne duplicaten op: niet indexeren, wel links volgen.
            'canonical' => $listingRoute,
            'robots' => $hasFilters || ($landingTitle !== null && $vacancies->total() === 0)
                ? 'noindex, follow'
                : null,
        ]);
    }

    private function landingMetaDescription(string $landingTitle): string
    {
        return __('View :title jobs in Belgium and apply directly on Sustainablejobs.be.', ['title' => $landingTitle]);
    }

    /**
     * @param  list<string>  $allowed
     * @return list<string>
     */
    private function selectedValues(Request $request, string $key, array $allowed): array
    {
        return collect((array) $request->query($key, []))
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn (string $v) => in_array($v, $allowed, true))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Aantal gepubliceerde vacatures per waarde, voor de tellers in de zijbalk.
     *
     * @return array<string, int>
     */
    private function countsFor(string $column): array
    {
        return Vacancy::query()
            ->published()
            ->whereNotNull($column)
            ->groupBy($column)
            ->selectRaw($column.' as value, count(*) as total')
            ->pluck('total', 'value')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /**
     * Tel per categorie de vacatures van alle specialismen die eronder vallen.
     *
     * @return array<string, int>
     */
    private function categoryCounts(): array
    {
        $specialismCounts = $this->countsFor('specialism');

        return collect(PortalOptions::CATEGORIES)
            ->map(fn (array $specialisms) => array_sum(array_intersect_key($specialismCounts, array_flip($specialisms))))
            ->all();
    }

    /**
     * Een vacature kan meerdere dienstverbanden hebben; tel elke waarde apart.
     *
     * @return array<string, int>
     */
    private function employmentTypeCounts(): array
    {
        return Vacancy::query()
            ->published()
            ->whereNotNull('employment_types')
            ->pluck('employment_types')
            ->flatten()
            ->countBy()
            ->all();
    }

    private function notifyApplication(VacancyResponse $application): void
    {
        $vacancy = $application->vacancy;
        SafeMail::send(config('mail.admin_address'), (new AdminVacancyApplicationMail($application))->locale('nl'));

        if ($vacancy->contact_email) {
            SafeMail::send($vacancy->contact_email, (new VacancyResponseMail($application))->locale($vacancy->locale));
        }

        SafeMail::send($application->email, (new VacancyResponseConfirmationMail($application))->locale(app()->getLocale()));
    }
}
