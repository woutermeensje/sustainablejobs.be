<?php

namespace App\Http\Controllers;

use App\Mail\FavoriteVacanciesMail;
use App\Models\Vacancy;
use App\Support\RegistrationGuard;
use App\Support\SafeMail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * "Mijn vacatures": vacatures die bezoekers met het hartje bewaren. De lijst met id's staat in de
 * browser (localStorage), zodat het ook zonder account werkt; de server levert de actuele gegevens
 * en mailt de lijst op verzoek naar de bezoeker.
 */
class FavoriteVacancyController extends Controller
{
    private const MAX = 50;

    public function index(Request $request): JsonResponse
    {
        $vacancies = $this->publishedVacancies($this->ids($request));

        return response()->json([
            'vacancies' => $vacancies->map(fn (Vacancy $vacancy) => [
                'id' => (string) $vacancy->id,
                'title' => (string) $vacancy->title,
                'company' => $vacancy->company_name,
                'location' => $vacancy->location,
                'url' => $vacancy->publicUrl(),
                'logo' => $vacancy->logoUrl(),
            ])->values(),
        ])->header('X-Robots-Tag', 'noindex');
    }

    public function mail(Request $request): JsonResponse
    {
        // Bots krijgen hetzelfde antwoord als mensen, zodat ze niet leren wat er misging.
        if (RegistrationGuard::isBot($request)) {
            Log::info('Favorieten mailen als spam geweigerd', ['ip' => $request->ip()]);

            return response()->json(['message' => __('Your list has been sent.')]);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => __('Please enter your email address.'),
            'email.email' => __('Please enter a valid email address.'),
        ]);

        $vacancies = $this->publishedVacancies($this->ids($request));

        if ($vacancies->isEmpty()) {
            return response()->json(['message' => __('You have not saved any (current) jobs yet.')], 422);
        }

        if (! SafeMail::send($validated['email'], (new FavoriteVacanciesMail($vacancies))->locale(app()->getLocale()))) {
            return response()->json(['message' => __('Sending failed. Please try again later.')], 500);
        }

        return response()->json(['message' => __('Your list has been sent to :email.', ['email' => $validated['email']])]);
    }

    /**
     * @return list<int>
     */
    private function ids(Request $request): array
    {
        return collect((array) $request->input('ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->take(self::MAX)
            ->values()
            ->all();
    }

    /**
     * Alleen vacatures die nog online staan, in de volgorde waarin ze bewaard zijn.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Vacancy>
     */
    private function publishedVacancies(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection();
        }

        return Vacancy::query()
            ->published()
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Vacancy $vacancy) => array_search($vacancy->id, $ids, true))
            ->values();
    }
}
