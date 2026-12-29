<?php

namespace App\Http\Controllers;

use App\Models\Vacancy;
use App\Support\Localization;
use App\Support\LocalizedSlug;
use App\Support\PortalOptions;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** robots.txt en sitemap.xml, dynamisch zodat ze altijd kloppen met wat er online staat. */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Disallow: /beoordelen/', '', 'Sitemap: '.route('seo.sitemap')];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $published = Vacancy::query()->published();

        // Elke pagina staat er in alle talen in, met de andere taal als alternate.
        $pages = collect([['alternates' => $this->routeAlternates('home'), 'lastmod' => (clone $published)->max('updated_at')]]);
        foreach (['vacancies.place', 'pricing', 'job-alerts.create', 'newsletter', 'contact'] as $name) {
            $pages->push(['alternates' => $this->routeAlternates($name)]);
        }

        // Alleen landingspagina's met vacatures: lege pagina's zijn dunne content (en staan op noindex).
        $lastUpdates = (clone $published)->whereNotNull('specialism')->groupBy('specialism')
            ->selectRaw('specialism, max(updated_at) as last_update')->pluck('last_update', 'specialism');

        $landings = collect(PortalOptions::SPECIALISMS)->mapWithKeys(fn (string $s) => [Str::slug($s) => [$s]])
            ->merge(collect(PortalOptions::categoryLandingPages())->map(fn (array $landing) => PortalOptions::specialismsForLanding($landing)));

        foreach ($landings as $slug => $specialisms) {
            if ($lastmod = $lastUpdates->only($specialisms)->max()) {
                $pages->push(['alternates' => LocalizedSlug::landingAlternates($slug), 'lastmod' => $lastmod]);
            }
        }

        // Een vacature is niet vertaald: alleen de URL in de taal waarin hij geplaatst is.
        foreach ((clone $published)->orderByDesc('updated_at')->get() as $vacancy) {
            $pages->push(['alternates' => [$vacancy->locale => $vacancy->canonicalUrl()], 'lastmod' => $vacancy->updated_at]);
        }

        $urls = $pages->flatMap(fn (array $page) => collect($page['alternates'])->map(fn (string $loc) => [
            'loc' => $loc,
            'alternates' => count($page['alternates']) > 1 ? $page['alternates'] : [],
            'lastmod' => $page['lastmod'] ?? null,
        ])->values());

        return response()->view('seo.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** @return array<string, string> taal => URL van een benoemde route */
    private function routeAlternates(string $name): array
    {
        return collect(Localization::available())
            ->mapWithKeys(fn (string $locale) => [$locale => route(Localization::routeName($name, $locale))])
            ->all();
    }
}
