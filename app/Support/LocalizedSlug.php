<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Vertaalde slugs van de vaste landingspagina's: /jobs/{specialisme|categorie}.
 * De slug in een taal is de vertaalde naam uit lang/{taal}.json ("Climate" → /fr/emplois/climat), zodat een
 * nieuwe vertaling automatisch een eigen URL krijgt. Intern blijft overal de Engelse slug de sleutel.
 */
class LocalizedSlug
{
    /** @var array<string, array<string, string>> */
    private static array $cache = [];

    /** @return array<string, string> Engelse slug => Engelse naam van alle /jobs/{…}-landingspagina's */
    public static function landings(): array
    {
        $landings = [];
        foreach (PortalOptions::SPECIALISMS as $specialism) {
            $landings[Str::slug($specialism)] = $specialism;
        }
        foreach (PortalOptions::categoryLandingPages() as $slug => $landing) {
            $landings[$slug] = $landing['title'];
        }

        return $landings;
    }

    /** /jobs/{slug} in de huidige (of opgegeven) taal. */
    public static function landingUrl(string $slug, ?string $locale = null): string
    {
        return Localization::route('vacancies.specialism', self::to('landings', $slug, $locale), locale: $locale);
    }

    /** @return array<string, string> taal => URL, voor Localization::setAlternates() */
    public static function landingAlternates(string $slug): array
    {
        return collect(Localization::available())->mapWithKeys(fn ($locale) => [$locale => self::landingUrl($slug, $locale)])->all();
    }

    /** Slug in een taal; onbekend = de Engelse slug. */
    public static function to(string $group, string $slug, ?string $locale = null): string
    {
        return self::map($group, $locale ?? Localization::current())[$slug] ?? $slug;
    }

    /** Engelse slug bij een vertaalde slug; null als onbekend. */
    public static function from(string $group, string $slug, ?string $locale = null): ?string
    {
        $locale ??= Localization::current();
        $english = array_search($slug, self::map($group, $locale), true);

        return $english === false ? null : $english;
    }

    /** @return array<string, string> Engelse slug => slug in die taal */
    public static function map(string $group, string $locale): array
    {
        return self::$cache[$group][$locale] ??= array_map(
            fn (string $name) => Str::slug(__($name, [], $locale)),
            self::$group()
        );
    }
}
