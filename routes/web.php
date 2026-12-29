<?php

use App\Http\Controllers\FavoriteVacancyController;
use App\Http\Controllers\JobAlertController;
use App\Http\Controllers\JobPostingController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PublicVacancyController;
use App\Http\Controllers\SeoController;
use App\Support\Localization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// / zelf heeft geen inhoud: door naar de taal van de browser (Nederlands als die er niet bij zit).
Route::get('/', fn (Request $request) => redirect()
    ->route(Localization::routeName('home', Localization::preferred($request->header('Accept-Language'))))
    ->header('Vary', 'Accept-Language'))
    ->name('root');

/*
| Alle pagina's per taal. Nederlandse routes houden hun gewone naam (route('pricing') = /nl/tarieven),
| Franse heten fr.{naam} (fr.pricing = /fr/tarifs). URL-delen staan in config/localized-routes.php.
*/
foreach (Localization::supported() as $locale) {
    $s = fn (string $slug): string => Localization::slug($slug, $locale);

    Route::prefix($locale)
        ->name($locale === Localization::DEFAULT ? '' : $locale.'.')
        ->group(function () use ($s): void {
            Route::get('/', [PublicVacancyController::class, 'index'])->name('home');

            // Bewaarde vacatures (hartje): actuele gegevens ophalen en de lijst mailen.
            Route::get($s('jobs').'/'.$s('saved'), [FavoriteVacancyController::class, 'index'])->name('vacancies.favorites');
            Route::post($s('jobs').'/'.$s('saved').'/'.$s('email'), [FavoriteVacancyController::class, 'mail'])
                ->middleware('throttle:5,10,favorites-mail')
                ->name('vacancies.favorites.mail');

            // De homepage ís het vacatureoverzicht; /vacatures zelf stuurt daarheen door.
            Route::get($s('jobs'), fn () => redirect()->to(Localization::route('home'), 301))->name('vacancies.index');
            Route::get($s('jobs').'/{specialism}', [PublicVacancyController::class, 'specialism'])
                ->where('specialism', '[a-z0-9\-]+')
                ->name('vacancies.specialism');
            Route::get($s('job').'/{slug}', [PublicVacancyController::class, 'show'])
                ->where('slug', '[a-z0-9\-]*-[0-9]+')
                ->name('vacancies.show');
            Route::post($s('job').'/{vacancy}/'.$s('apply'), [PublicVacancyController::class, 'respond'])
                ->whereNumber('vacancy')
                ->middleware('throttle:10,10,apply')
                ->name('vacancies.respond');

            Route::get($s('post-a-job'), [JobPostingController::class, 'create'])->name('vacancies.place');
            Route::post($s('post-a-job'), [JobPostingController::class, 'store'])
                ->middleware('throttle:5,10,post-job')
                ->name('vacancies.place.store');
            Route::get($s('post-a-job').'/'.$s('received'), [JobPostingController::class, 'received'])->name('vacancies.place.received');

            Route::view($s('pricing'), 'pricing')->name('pricing');
            Route::view($s('contact'), 'contact')->name('contact');

            Route::get($s('job-alerts'), [JobAlertController::class, 'create'])->name('job-alerts.create');
            Route::post($s('job-alerts'), [JobAlertController::class, 'store'])
                ->middleware('throttle:5,10,job-alerts')
                ->name('job-alerts.store');
            Route::get($s('newsletter'), [NewsletterController::class, 'show'])->name('newsletter');
            Route::post($s('newsletter'), [NewsletterController::class, 'store'])
                ->middleware('throttle:5,10,newsletter')
                ->name('newsletter.store');
        });
}

// Goedkeuren of afwijzen vanuit de beheerdersmail. De link is ondertekend en 30 dagen geldig.
Route::middleware('signed')->whereNumber('vacancy')->group(function (): void {
    Route::get('/beoordelen/{vacancy}/goedkeuren', [JobPostingController::class, 'confirm'])->name('vacancies.place.approve');
    Route::post('/beoordelen/{vacancy}/goedkeuren', [JobPostingController::class, 'approve']);
    Route::get('/beoordelen/{vacancy}/afwijzen', [JobPostingController::class, 'confirm'])->name('vacancies.place.reject');
    Route::post('/beoordelen/{vacancy}/afwijzen', [JobPostingController::class, 'reject']);
});

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
