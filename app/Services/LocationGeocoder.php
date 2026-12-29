<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Zet een plaatsnaam of postcode (wereldwijd) om naar coördinaten, voor zoeken binnen een straal.
 *
 * - Plaatsen: OpenStreetMap Nominatim (gratis, geen API-sleutel). Gebruiksregels: maximaal 1 verzoek per seconde,
 *   een herkenbare User-Agent en resultaten cachen. Daarom wordt elke plaats maar één keer opgevraagd.
 * - Nederlandse postcodes: PDOK Locatieserver (overheid), die kent postcodes nauwkeuriger dan Nominatim.
 */
class LocationGeocoder
{
    private const NOMINATIM = 'https://nominatim.openstreetmap.org/search';

    private const PDOK = 'https://api.pdok.nl/bzk/locatieserver/search/v3_1/free';

    /** Nominatim: verzoeken minstens zo ver uit elkaar (in microseconden). */
    private const NOMINATIM_INTERVAL = 1_100_000;

    /** Alleen plekken met een duidelijke plaats; een land of provincie is te groot voor een straal van een paar km. */
    private const PLACE_TYPES = [
        'city', 'town', 'village', 'hamlet', 'municipality', 'suburb', 'city_district', 'borough',
        'quarter', 'neighbourhood', 'postcode',
    ];

    /** Locaties zonder vaste plek; die hebben geen coördinaten. */
    private const NOT_A_PLACE = [
        'remote', 'fully remote', 'hybrid', 'worldwide', 'anywhere', 'global', 'europe', 'home based', 'home-based',
        'work from home', 'various locations', 'multiple locations',
        'thuiswerk', 'thuis', 'op afstand', 'hybride', 'nederland', 'belgië', 'belgie', 'belgique', 'heel belgië', 'vlaanderen', 'wallonië', 'télétravail', 'landelijk', 'diverse locaties',
    ];

    /**
     * @return array{lat: float, lng: float}|null
     */
    public function geocode(?string $location): ?array
    {
        $query = $this->normalize((string) $location);
        if ($query === null) {
            return null;
        }

        $key = 'geocode:'.md5($query);
        if (Cache::has($key)) {
            return Cache::get($key) ?: null;
        }

        try {
            $coordinates = $this->isDutchPostcode($query) ? $this->pdok($query) : $this->nominatim($query);
        } catch (Throwable $e) {
            report($e);
            // Storing: tien minuten niet opnieuw proberen, zodat een onbereikbare dienst het zoeken niet steeds vertraagt.
            Cache::put($key, false, now()->addMinutes(10));

            return null;
        }

        // Onbekende plaatsen een dag onthouden, gevonden plaatsen voor altijd.
        $coordinates
            ? Cache::forever($key, $coordinates)
            : Cache::put($key, false, now()->addDay());

        return $coordinates;
    }

    /**
     * Is de tekst precies een bekende plaatsnaam of Nederlandse postcode? Bedoeld voor het functieveld:
     * "Rotterdam" is een plaats, "ESG" of een half getypt "Rotter" niet.
     *
     * Bewust zonder nieuwe Nominatim-verzoeken (die staan geen zoeken-tijdens-typen toe): een plaats telt als
     * die bij een vacature als locatie staat, of eerder al is opgezocht via het plaatsveld.
     *
     * @param  iterable<string>  $knownLocations  locaties van vacatures
     */
    public function isPlaceName(string $text, iterable $knownLocations = []): bool
    {
        $name = $this->normalize($text);
        if ($name === null || ! preg_match('/^[\p{L}\s\'.-]+$/u', $name) && ! $this->isDutchPostcode($name)) {
            return false;
        }

        if ($this->isDutchPostcode($name)) {
            return $this->geocode($name) !== null;
        }

        foreach ($knownLocations as $location) {
            if ($this->normalize((string) $location) === $name) {
                return true;
            }
        }

        return (bool) Cache::get('geocode:'.md5($name));
    }

    /**
     * Hemelsbrede afstand in kilometers (haversine).
     */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function nominatim(string $query): ?array
    {
        foreach ($this->nominatimRequest(['q' => $query, 'limit' => 5, 'countrycodes' => str_contains($query, ',') ? null : 'be,nl,lu,fr,de']) as $result) {
            if (in_array($result['addresstype'] ?? '', self::PLACE_TYPES, true)) {
                return ['lat' => (float) $result['lat'], 'lng' => (float) $result['lon']];
            }
        }

        return null;
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function pdok(string $postcode): ?array
    {
        $response = Http::timeout(3)->get(self::PDOK, [
            'q' => strtoupper($postcode),
            'fq' => 'type:postcode',
            'fl' => 'centroide_ll',
            'rows' => 1,
        ])->throw();

        $point = $response->json('response.docs.0.centroide_ll');

        return is_string($point) && preg_match('/POINT\(([-\d.]+) ([-\d.]+)\)/', $point, $m)
            ? ['lat' => (float) $m[2], 'lng' => (float) $m[1]]
            : null;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return list<array<string, mixed>>
     */
    private function nominatimRequest(array $params): array
    {
        $this->waitForNominatimSlot();

        $response = Http::timeout(4)
            ->withHeaders([
                // Verplicht volgens de Nominatim-gebruiksregels: een herkenbare applicatie.
                'User-Agent' => 'Sustainablejobs.be job board (https://sustainablejobs.be)',
                'Accept-Language' => 'en',
            ])
            ->get(self::NOMINATIM, array_filter($params) + ['format' => 'jsonv2'])
            ->throw();

        return (array) $response->json();
    }

    /**
     * Houdt minstens één seconde tussen Nominatim-verzoeken, ook over meerdere verzoeken heen (via de cache).
     */
    private function waitForNominatimSlot(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $next = (int) Cache::get('geocode:nominatim-next', 0);
        $now = (int) (microtime(true) * 1_000_000);

        if ($next > $now) {
            usleep(min($next - $now, self::NOMINATIM_INTERVAL));
        }

        Cache::put('geocode:nominatim-next', max($next, $now) + self::NOMINATIM_INTERVAL, now()->addMinute());
    }

    private function isDutchPostcode(string $query): bool
    {
        return (bool) preg_match('/^\d{4}\s?[a-z]{2}$/i', $query);
    }

    private function normalize(string $location): ?string
    {
        // "Amsterdam (hybrid)" → "amsterdam"; "Paris, France / Remote" → "paris, france"; "2641 re" → "2641re".
        $query = Str::lower(trim(preg_replace('/\(.*?\)/', '', $location)));
        $query = trim(preg_replace('/\s*(\/|\bor\b|\bof\b|\+|&)\s*('.implode('|', array_map('preg_quote', self::NOT_A_PLACE)).')\b.*$/u', '', $query));
        $query = preg_replace('/\b(\d{4})\s?([a-z]{2})\b/', '$1$2', $query);
        $query = trim($query, " \t,.-/");

        if ($query === '' || in_array($query, self::NOT_A_PLACE, true) || ! preg_match('/\p{L}/u', $query)) {
            return null;
        }

        return $query;
    }
}
