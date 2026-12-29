<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Elke taal van de site (config('app.locales')) staat onder een eigen prefix: /nl/ en /fr/.
 * Nederlands is de hoofdtaal: die routes houden hun gewone naam (pricing), Franse heten fr.pricing.
 * De teksten in de code zijn Engels en dienen alleen als sleutel; de vertalingen staan in lang/{taal}.json.
 * Pagina's die bij elkaar horen zijn elkaars "alternates": die komen als hreflang in de <head> en de
 * taalwisselaar linkt ernaar. In Blade beschikbaar als Taal::…
 */
class Localization
{
    public const DEFAULT = 'nl';

    /** Verborgen formulierveld: een POST vanaf een vertaalde pagina naar een Nederlandse route blijft in die taal. */
    public const INPUT = '_locale';

    private const ATTRIBUTE = 'locale_alternates';
    private const NO_HREFLANG = 'locale_alternates_no_hreflang';

    /** @return list<string> alle talen, hoofdtaal eerst */
    public static function supported(): array
    {
        return array_keys(config('app.locales'));
    }

    /** @return list<string> talen waarvan de routenaam een prefix heeft (alles behalve Nederlands) */
    public static function prefixed(): array
    {
        return array_values(array_diff(self::supported(), [self::DEFAULT]));
    }

    /** @return list<string> talen met een eigen homepage; de taalwisselaar toont alleen deze */
    public static function available(): array
    {
        return array_values(array_filter(self::supported(), fn ($locale) => Route::has(self::routeName('home', $locale))));
    }

    public static function current(): string
    {
        return app()->getLocale();
    }

    public static function isDefault(): bool
    {
        return self::current() === self::DEFAULT;
    }

    public static function name(string $locale): string
    {
        return config("app.locales.$locale.name", $locale);
    }

    /** Vlagicoon voor de taalwisselaar (public/images/flags/{vlag}.svg). */
    public static function flagUrl(string $locale): string
    {
        return asset('images/flags/'.config("app.locales.$locale.flag", $locale).'.svg');
    }

    /** Open Graph-locale, bv. fr_FR. */
    public static function ogLocale(?string $locale = null): string
    {
        return config('app.locales.'.($locale ?? self::current()).'.og', 'nl_BE');
    }

    /** Waarde voor hreflang, bv. nl-BE: zo weet Google dat deze site voor België is (en niet dubbel met .nl). */
    public static function hreflang(string $locale): string
    {
        return config("app.locales.$locale.hreflang", $locale);
    }

    /** Taal van het pad: /fr/… is Frans; alles zonder taalprefix is Nederlands. */
    public static function fromPath(string $path): string
    {
        $first = explode('/', trim($path, '/'))[0];

        return in_array($first, self::supported(), true) ? $first : self::DEFAULT;
    }

    /** Routenaam in een taal: "pricing" → "fr.pricing". */
    public static function routeName(string $name, string $locale): string
    {
        return $locale === self::DEFAULT ? $name : $locale.'.'.$name;
    }

    /** Routenaam zonder taal: "fr.pricing" → "pricing". */
    public static function baseRouteName(string $name): string
    {
        $prefix = explode('.', $name, 2);

        return count($prefix) === 2 && in_array($prefix[0], self::prefixed(), true) ? $prefix[1] : $name;
    }

    /** URL-deel in een taal uit config/localized-routes.php; de Engelse term is de sleutel. */
    public static function slug(string $slug, ?string $locale = null): string
    {
        $locale ??= self::current();

        return config("localized-routes.slugs.$slug.$locale") ?? $slug;
    }

    /**
     * Tegenhangers van de huidige pagina.
     *
     * Met $hreflang = false linkt alleen de taalwisselaar ernaar, zonder hreflang in de <head>: voor pagina's
     * waarvan de inhoud zelf niet vertaald is (bv. een Nederlandse vacaturetekst met Franse knoppen).
     *
     * @param  array<string, ?string>  $urls  taal => absolute URL
     */
    public static function setAlternates(array $urls, bool $hreflang = true): void
    {
        request()->attributes->set(self::ATTRIBUTE, array_filter($urls));
        request()->attributes->set(self::NO_HREFLANG, ! $hreflang);
    }

    /** Alternates voor de hreflang-tags in de <head>. */
    public static function hreflangAlternates(): array
    {
        return request()->attributes->get(self::NO_HREFLANG) ? [] : self::alternates();
    }

    /** @return array<string, string> taal => absolute URL; alleen gevuld als er naast de huidige taal minstens één andere is */
    public static function alternates(): array
    {
        $request = request();
        if ($request->attributes->has(self::ATTRIBUTE)) {
            $alternates = $request->attributes->get(self::ATTRIBUTE);

            return count($alternates) > 1 ? $alternates : [];
        }

        $route = $request->route();
        $name = $route?->getName();
        if (! $name || ! $request->isMethod('GET')) {
            return [];
        }

        $base = self::baseRouteName($name);
        // Alleen parameters uit het pad: Route::view() zet ook 'view' en 'status' als parameter.
        $parameters = array_intersect_key($route->parameters(), array_flip($route->parameterNames()));

        $alternates = [];
        foreach (self::supported() as $locale) {
            if (Route::has(self::routeName($base, $locale))) {
                $alternates[$locale] = route(self::routeName($base, $locale), $parameters);
            }
        }

        return count($alternates) > 1 ? $alternates : [];
    }

    /** Link voor de taalwisselaar: dezelfde pagina in de andere taal, anders de homepage van die taal. */
    public static function switchUrl(string $locale): string
    {
        return self::alternates()[$locale]
            ?? route(Route::has(self::routeName('home', $locale)) ? self::routeName('home', $locale) : 'home');
    }

    /** Benoemde route in de huidige taal: de vertaalde variant als die bestaat, anders de Nederlandse. */
    public static function route(string $name, mixed $parameters = [], bool $absolute = true, ?string $locale = null): string
    {
        $localized = self::routeName($name, $locale ?? self::current());

        return route(Route::has($localized) ? $localized : $name, $parameters, $absolute);
    }

    /** request()->routeIs() dat ook de vertaalde varianten van de patronen meetelt. */
    public static function routeIs(string ...$patterns): bool
    {
        $request = request();

        foreach (self::supported() as $locale) {
            if ($request->routeIs(...array_map(fn ($pattern) => self::routeName($pattern, $locale), $patterns))) {
                return true;
            }
        }

        return false;
    }

    /** Verborgen veld voor formulieren die naar een Nederlandse route posten. */
    public static function formField(): string
    {
        return self::isDefault() ? '' : '<input type="hidden" name="'.self::INPUT.'" value="'.e(self::current()).'">';
    }

    /** Beste taal uit de Accept-Language-header; alleen voor de taalkeuze op / zelf. */
    public static function preferred(?string $header): string
    {
        $best = self::DEFAULT;
        $bestQuality = 0.0;

        foreach (explode(',', (string) $header) as $part) {
            [$tag, $quality] = array_pad(explode(';q=', trim($part)), 2, '1');
            $locale = strtolower(substr(trim($tag), 0, 2));
            if (in_array($locale, self::supported(), true) && (float) $quality > $bestQuality) {
                [$best, $bestQuality] = [$locale, (float) $quality];
            }
        }

        return $best;
    }
}
