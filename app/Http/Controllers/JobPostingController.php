<?php

namespace App\Http\Controllers;

use App\Mail\AdminVacancySubmittedMail;
use App\Mail\JobPostingPublishedMail;
use App\Mail\JobPostingReceivedMail;
use App\Models\Vacancy;
use App\Support\Localization;
use App\Support\PortalOptions;
use App\Support\RegistrationGuard;
use App\Support\RichText;
use App\Support\SafeMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Vacature plaatsen zonder account. De vacature blijft "pending" tot de beheerder hem goedkeurt
 * via de ondertekende link in de mail.
 */
class JobPostingController extends Controller
{
    private const TIMEZONE = 'Europe/Brussels';

    public function create(Request $request): View
    {
        $package = (string) old('package', $request->query('package'));

        return view('post-a-job', [
            'vacancy' => new Vacancy(),
            'package' => array_key_exists($package, Vacancy::PACKAGES) ? $package : '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $received = redirect()->to(Localization::route('vacancies.place.received'));

        // Bots krijgen dezelfde bevestiging als mensen, zodat ze niet leren wat er misging.
        if (RegistrationGuard::isBot($request, [$request->input('contact_first_name'), $request->input('contact_last_name')])) {
            Log::info('Vacature plaatsen als spam geweigerd', ['ip' => $request->ip()]);

            return $received;
        }

        $request->merge(['contact_email' => Str::lower(trim((string) $request->input('contact_email')))]);
        $data = $this->validated($request);

        if ($data['package'] === 'gratis' && Vacancy::freeJobsLeft($data['contact_email']) === 0) {
            throw ValidationException::withMessages([
                'package' => __('You already have :count free jobs online. Take one offline first, or choose a Standard or Spotlight job.', ['count' => Vacancy::FREE_LIMIT]),
            ]);
        }

        // Alleen lege opmaak (bijv. <p><br></p>) telt niet als tekst.
        if (RichText::toPlainText($data['description']) === '') {
            throw ValidationException::withMessages(['description' => __('Please enter a job description.')]);
        }

        $vacancy = Vacancy::create(array_merge(Arr::except($data, 'logo'), [
            'description' => RichText::render($data['description'])->toHtml(),
            'logo_path' => $request->file('logo')->store('vacancies/logos', config('filesystems.media_disk')),
            'skills' => Vacancy::normalizeSkills($data['skills'] ?? []) ?: null,
            'salary_period' => filled($data['salary_min'] ?? null) || filled($data['salary_max'] ?? null) ? ($data['salary_period'] ?? 'month') : null,
            // De sluitingsdatum geldt tot en met die dag.
            'expires_at' => filled($data['expires_at'] ?? null)
                ? Carbon::parse($data['expires_at'], self::TIMEZONE)->endOfDay()->utc()
                : null,
            'locale' => Localization::current(),
            'status' => Vacancy::STATUS_PENDING,
        ]));

        SafeMail::send($vacancy->contact_email, (new JobPostingReceivedMail($vacancy))->locale($vacancy->locale));
        SafeMail::send(config('mail.admin_address'), (new AdminVacancySubmittedMail(
            $vacancy,
            approveUrl: URL::temporarySignedRoute('vacancies.place.approve', now()->addDays(30), $vacancy),
            rejectUrl: URL::temporarySignedRoute('vacancies.place.reject', now()->addDays(30), $vacancy),
        ))->locale('nl'));

        return $received->with('posting_email', $vacancy->contact_email);
    }

    public function received(): View
    {
        return view('vacancies.posting-received', ['robots' => 'noindex, follow']);
    }

    /**
     * De link uit de beheerdersmail toont eerst een knop. Mailscanners openen links automatisch,
     * en die mogen een vacature niet per ongeluk goedkeuren of afwijzen.
     */
    public function confirm(Request $request, Vacancy $vacancy): View
    {
        return view('vacancies.posting-moderated', [
            'vacancy' => $vacancy,
            'action' => $request->routeIs('vacancies.place.approve') ? 'approve' : 'reject',
            'title' => 'Vacature beoordelen',
            'robots' => 'noindex, nofollow',
        ]);
    }

    public function approve(Request $request, Vacancy $vacancy): RedirectResponse
    {
        if ($vacancy->status === Vacancy::STATUS_PENDING) {
            $vacancy->update(['status' => Vacancy::STATUS_ONLINE, 'published_at' => now()]);
            SafeMail::send($vacancy->contact_email, (new JobPostingPublishedMail($vacancy))->locale($vacancy->locale));
        }

        return redirect()->to($request->fullUrl());
    }

    public function reject(Request $request, Vacancy $vacancy): RedirectResponse
    {
        if ($vacancy->status === Vacancy::STATUS_PENDING) {
            $vacancy->update(['status' => Vacancy::STATUS_REJECTED]);
        }

        return redirect()->to($request->fullUrl());
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'package' => ['required', Rule::in(array_keys(Vacancy::PACKAGES))],
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'title' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'employment_types' => ['required', 'array', 'min:1'],
            'employment_types.*' => ['string', Rule::in(PortalOptions::EMPLOYMENT_TYPES)],
            'specialism' => ['nullable', 'string', Rule::in(PortalOptions::SPECIALISMS)],
            'skills' => ['nullable', 'array', 'max:15'],
            'skills.*' => ['nullable', 'string', 'max:40'],
            'description' => ['required', 'string', 'max:60000'],
            'salary_min' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'salary_max' => array_merge(['nullable', 'integer', 'min:1', 'max:1000000'], $request->filled('salary_min') ? ['gte:salary_min'] : []),
            'salary_period' => ['nullable', Rule::in(array_keys(Vacancy::SALARY_PERIODS))],
            'hours_per_week' => ['nullable', 'integer', 'min:1', 'max:80'],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.now(self::TIMEZONE)->toDateString()],
            'apply_url' => ['nullable', 'url:http,https', 'max:2048'],
            'company_name' => ['required', 'string', 'max:255'],
            'website_url' => ['nullable', 'url:http,https', 'max:2048'],
            'contact_first_name' => ['required', 'string', 'max:80'],
            'contact_last_name' => ['required', 'string', 'max:80'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-\s\/.]{8,}$/'],
        ], [
            'package.required' => __('Please choose a package.'),
            'logo.required' => __('Please upload your company logo: we show it with your job.'),
            'title.required' => __('Please enter a job title.'),
            'location.required' => __('Please enter a location.'),
            'employment_types.required' => __('Please choose at least one employment type.'),
            'description.required' => __('Please enter a job description.'),
            'salary_max.gte' => __('The maximum salary must be higher than the minimum.'),
            'hours_per_week.*' => __('Hours per week must be between 1 and 80.'),
            'skills.max' => __('Please choose no more than 15 skills.'),
            'skills.*.max' => __('A skill may be no longer than 40 characters.'),
            'expires_at.*' => __('Please choose a closing date from today onwards.'),
            'specialism.in' => __('Please choose a field from the list.'),
            'apply_url.url' => __('Please enter a full link, starting with https://.'),
            'website_url.url' => __('Please enter a full link, starting with https://.'),
            'company_name.required' => __('Please enter the name of your organisation.'),
            'contact_first_name.required' => __('Please enter your first name.'),
            'contact_last_name.required' => __('Please enter your last name.'),
            'contact_email.required' => __('Please enter your email address.'),
            'contact_email.email' => __('Please enter a valid email address.'),
            'contact_phone.regex' => __('Please enter a valid phone number.'),
        ]);
    }
}
