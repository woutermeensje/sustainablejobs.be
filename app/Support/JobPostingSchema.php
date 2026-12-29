<?php

namespace App\Support;

use App\Models\Vacancy;
use Illuminate\Support\Str;

/**
 * JobPosting-structured data voor Google for Jobs, volgens
 * https://developers.google.com/search/docs/appearance/structured-data/job-posting
 * Hoort alleen op de eigen pagina van één vacature, nooit op een overzichtspagina.
 */
class JobPostingSchema
{
    /** Onze dienstverbanden naar de waarden die Google accepteert (plus de oude Nederlandse waarden). */
    private const EMPLOYMENT_TYPES = [
        'Full-time' => 'FULL_TIME',
        'Part-time' => 'PART_TIME',
        'Freelance' => 'CONTRACTOR',
        'Temporary' => 'TEMPORARY',
        'Interim' => 'TEMPORARY',
        'Internship' => 'INTERN',
        'Traineeship' => 'FULL_TIME',
        'Volunteer' => 'VOLUNTEER',
        'Fulltime' => 'FULL_TIME',
        'Parttime' => 'PART_TIME',
        'Stage' => 'INTERN',
    ];

    /** Landnaam in de locatie (Engels of Nederlands) naar ISO-landcode; zonder land geldt België. */
    private const COUNTRIES = [
        'BE' => 'belgi[eë]|belgium|belgique',
        'NL' => 'nederland|netherlands|pays-bas',
        'DE' => 'duitsland|germany|deutschland',
        'FR' => 'frankrijk|france',
        'GB' => 'united kingdom|verenigd koninkrijk|england|engeland|scotland|schotland|\\buk\\b',
        'IE' => 'ierland|ireland',
        'ES' => 'spanje|spain|españa',
        'PT' => 'portugal',
        'IT' => 'itali[eë]|italy',
        'AT' => 'oostenrijk|austria',
        'CH' => 'zwitserland|switzerland',
        'DK' => 'denemarken|denmark',
        'SE' => 'zweden|sweden',
        'NO' => 'noorwegen|norway',
        'FI' => 'finland',
        'PL' => 'polen|poland',
        'US' => 'united states|verenigde staten|\\busa\\b',
        'CA' => 'canada',
        'AU' => 'australi[eë]|australia',
    ];

    /** Provincies en gewesten. Antwerpen, Luik en Namen ontbreken bewust: dat is vrijwel altijd de stad. */
    private const PROVINCES = [
        'Vlaanderen', 'Wallonië', 'Flandre', 'Wallonie', 'Limburg', 'Oost-Vlaanderen', 'West-Vlaanderen',
        'Vlaams-Brabant', 'Waals-Brabant', 'Henegouwen', 'Hainaut', 'Luxembourg', 'Brabant wallon',
    ];

    private const REMOTE_PATTERN = '/\b(remote|thuiswerk\w*|thuis|op afstand|hybride|hybrid|work from home|télétravail|teletravail|à distance)\b/iu';

    /**
     * @return array<string, mixed>
     */
    public static function for(Vacancy $vacancy): array
    {
        $postedAt = $vacancy->published_at ?? $vacancy->created_at;

        $schema = [
            '@context' => 'https://schema.org/',
            '@type' => 'JobPosting',
            'title' => (string) $vacancy->title,
            'description' => (string) RichText::render($vacancy->description),
            'datePosted' => $postedAt?->toIso8601String(),
            'validThrough' => $vacancy->expires_at?->toIso8601String(),
            'hiringOrganization' => self::organization($vacancy),
            'identifier' => [
                '@type' => 'PropertyValue',
                'name' => 'Sustainablejobs.be',
                'value' => (string) $vacancy->id,
            ],
            'url' => $vacancy->canonicalUrl(),
            // Bezoekers solliciteren op de vacaturepagina zelf, zonder account.
            'directApply' => true,
        ];

        $schema += self::location((string) $vacancy->location);

        if ($types = self::employmentTypes($vacancy)) {
            $schema['employmentType'] = count($types) === 1 ? $types[0] : $types;
        }

        if ($salary = self::salary($vacancy)) {
            $schema['baseSalary'] = $salary;
        }

        if ($vacancy->specialism) {
            $schema['occupationalCategory'] = $vacancy->specialism;
        }

        if (filled($vacancy->skills)) {
            $schema['skills'] = implode(', ', $vacancy->skills);
        }

        return array_filter($schema, fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @return array<string, mixed>
     */
    private static function organization(Vacancy $vacancy): array
    {
        $logo = $vacancy->logoUrl();

        return array_filter([
            '@type' => 'Organization',
            'name' => $vacancy->company_name,
            'sameAs' => $vacancy->website_url,
            'logo' => $logo ? url($logo) : null,
        ]);
    }

    /**
     * Fysieke werkplek en/of thuiswerken. Hybride vacatures krijgen beide, zoals Google voorschrijft.
     *
     * @return array<string, mixed>
     */
    private static function location(string $location): array
    {
        // Geen locatie: werk op afstand. Zonder plaats zou Google de vacature afkeuren of nauwelijks tonen.
        // Google eist dan een land waar kandidaten mogen wonen.
        if (trim($location) === '') {
            return [
                'jobLocationType' => 'TELECOMMUTE',
                'applicantLocationRequirements' => ['@type' => 'Country', 'name' => 'BE'],
            ];
        }

        $country = self::countryIn($location);

        $isRemote = preg_match(self::REMOTE_PATTERN, $location) === 1;
        $countryNames = '/\b('.implode('|', self::COUNTRIES).'|the|europa|europe)\b/iu';
        $place = trim(preg_replace([$countryNames, self::REMOTE_PATTERN, '/[()\/,|+&]+|\s-\s|\bof\b|\ben\b|\bor\b|\band\b/iu'], ' ', $location));
        $place = trim(preg_replace('/\s+/', ' ', $place));

        $result = [];

        if ($place !== '' || ! $isRemote) {
            $address = ['@type' => 'PostalAddress', 'addressCountry' => $country];
            $province = collect(self::PROVINCES)->first(fn (string $p) => Str::lower($p) === Str::lower($place));

            if ($province) {
                $address['addressRegion'] = $province;
            } elseif ($place !== '') {
                $address['addressLocality'] = $place;
            }

            $result['jobLocation'] = ['@type' => 'Place', 'address' => $address];
        }

        if ($isRemote) {
            $result['jobLocationType'] = 'TELECOMMUTE';
            $result['applicantLocationRequirements'] = ['@type' => 'Country', 'name' => $country];
        }

        return $result;
    }

    /**
     * ISO-landcode van het land dat in de tekst genoemd wordt; zonder land geldt België.
     */
    private static function countryIn(string $text): string
    {
        return collect(self::COUNTRIES)
            ->filter(fn (string $pattern) => preg_match('/'.$pattern.'/iu', $text) === 1)
            ->keys()
            ->first() ?? 'BE';
    }

    /**
     * @return list<string>
     */
    private static function employmentTypes(Vacancy $vacancy): array
    {
        return collect((array) $vacancy->employment_types)
            ->map(fn ($type) => self::EMPLOYMENT_TYPES[$type] ?? null)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private const SALARY_UNITS = ['hour' => 'HOUR', 'month' => 'MONTH', 'year' => 'YEAR'];

    /**
     * Eenheid uit het formulier; bij oudere vacatures zonder periode leiden we die af uit de hoogte.
     *
     * @return array<string, mixed>|null
     */
    private static function salary(Vacancy $vacancy): ?array
    {
        $min = (int) $vacancy->salary_min;
        $max = (int) $vacancy->salary_max;

        if ($min <= 0 && $max <= 0) {
            return null;
        }

        $reference = max($min, $max);
        $unit = self::SALARY_UNITS[$vacancy->salary_period] ?? match (true) {
            $reference <= 250 => 'HOUR',
            $reference <= 25000 => 'MONTH',
            default => 'YEAR',
        };

        $value = ['@type' => 'QuantitativeValue', 'unitText' => $unit];
        $value += match (true) {
            $min > 0 && $max > 0 && $min !== $max => ['minValue' => $min, 'maxValue' => $max],
            $min > 0 && $max > 0 => ['value' => $min],
            $min > 0 => ['minValue' => $min],
            default => ['maxValue' => $max],
        };

        return ['@type' => 'MonetaryAmount', 'currency' => 'EUR', 'value' => $value];
    }
}
