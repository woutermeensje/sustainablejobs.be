<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Alle Engelse teksten die de publieke site vertaalt: de __()-/trans_choice()-aanroepen in views en
 * code, plus de vaste lijsten die dynamisch vertaald worden (specialismen, categorieën …).
 * Gebruikt door `php artisan translations:missing` en de test die controleert dat elke taal compleet is.
 */
class TranslationKeys
{
    /** Alles waar vertaalbare teksten in staan. */
    public const PATHS = ['resources/views', 'app'];

    /** @return list<string> */
    public static function all(): array
    {
        return collect(self::fromCode())->merge(self::fromLists())->reject(fn (string $key) => $key === '…')->reject(fn (string $key) => $key === '…')->reject(fn (string $key) => $key === '…')->reject(fn (string $key) => $key === '…')->unique()->sort()->values()->all();
    }

    /** @return list<string> sleutels zonder vertaling in lang/{taal}.json */
    public static function missing(string $locale): array
    {
        $path = lang_path($locale.'.json');
        $translations = is_file($path) ? json_decode(File::get($path), true) : [];

        return array_values(array_filter(self::all(), fn (string $key) => ! array_key_exists($key, $translations)));
    }

    /** @return list<string> */
    private static function fromCode(): array
    {
        $keys = [];

        foreach (self::PATHS as $path) {
            $full = base_path($path);
            $files = is_dir($full) ? File::allFiles($full) : [new \SplFileInfo($full)];

            foreach ($files as $file) {
                $source = File::get($file->getPathname());
                // __('…') en trans_choice('…'), met enkele of dubbele aanhalingstekens (geen variabelen).
                preg_match_all('/(?:__|trans_choice)\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\$]|\\\\.)*")\s*[,)]/s', $source, $matches);

                foreach ($matches[1] as $literal) {
                    $quote = $literal[0];
                    $text = substr($literal, 1, -1);
                    $keys[] = $quote === "'" ? str_replace(["\\'", '\\\\'], ["'", '\\'], $text) : stripcslashes($text);
                }
            }
        }

        return $keys;
    }

    /** @return list<string> */
    private static function fromLists(): array
    {
        $keys = array_merge(
            PortalOptions::SPECIALISMS,
            array_keys(PortalOptions::CATEGORIES),
            array_column(PortalOptions::CATEGORY_LANDING_PAGES, 'title'),
            PortalOptions::EMPLOYMENT_TYPES,
            array_values(\App\Models\Vacancy::SALARY_PERIODS),
            array_column(\App\Models\Vacancy::PACKAGES, 'label'),
            array_column(\App\Models\Vacancy::PACKAGES, 'price'),
        );

        return $keys;
    }
}
