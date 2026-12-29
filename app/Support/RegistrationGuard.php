<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

/**
 * Eenvoudige botbescherming voor alle publieke formulieren (overgenomen uit de inlog-omgeving):
 * een onzichtbaar honeypot-veld, een versleutelde starttijd met minimale invulduur, en een controle op inhoud
 * die op een bot wijst (zie looksLikeSpam).
 */
class RegistrationGuard
{
    public const HONEYPOT_FIELD = 'registration_company_reference';
    public const STARTED_AT_FIELD = 'registration_started_at';
    public const MATH_FIELD = 'math_answer';
    public const MATH_TOKEN_FIELD = 'math_token';
    private const MINIMUM_SECONDS = 3;

    public static function startedAtToken(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    /**
     * Gooit een validatiefout als het formulier van een bot lijkt te komen.
     *
     * @param  array<int, mixed>  $names  voor- en achternaam (geen bedrijfsnaam: die mag CamelCase zijn)
     */
    public static function ensureHuman(Request $request, array $names = [], ?string $text = null): void
    {
        if (self::isBot($request, $names, $text)) {
            throw ValidationException::withMessages([
                'registration' => __('Something went wrong while submitting the form. Please try again.'),
            ]);
        }
    }

    /**
     * @param  array<int, mixed>  $names  voor- en achternaam (geen bedrijfsnaam: die mag CamelCase zijn)
     */
    public static function isBot(Request $request, array $names = [], ?string $text = null): bool
    {
        if ($request->filled(self::HONEYPOT_FIELD)) {
            return true;
        }

        try {
            $startedAt = (int) Crypt::decryptString((string) $request->input(self::STARTED_AT_FIELD));
        } catch (DecryptException) {
            return true;
        }

        if ($startedAt <= 0 || now()->timestamp - $startedAt < self::MINIMUM_SECONDS) {
            return true;
        }

        return self::looksLikeSpam($names, $text);
    }

    /**
     * Rekensommetje (partial partials.math-question). Het antwoord zit versleuteld in het formulier, met een tijdstip,
     * zodat een bot niet één opgelost paar eindeloos kan hergebruiken en we geen sessie nodig hebben.
     *
     * @return array{question: string, token: string}
     */
    public static function mathQuestion(): array
    {
        $a = random_int(1, 9);
        $b = random_int(1, 9);

        return [
            'question' => "{$a} + {$b}",
            'token' => Crypt::encryptString(($a + $b).'|'.now()->timestamp),
        ];
    }

    public static function mathAnswerIsCorrect(Request $request): bool
    {
        $answer = $request->input(self::MATH_FIELD);
        $answer = is_string($answer) ? trim($answer) : '';
        $token = $request->input(self::MATH_TOKEN_FIELD);
        if ($answer === '' || ! ctype_digit($answer) || ! is_string($token)) {
            return false;
        }

        try {
            [$correct, $createdAt] = array_map('intval', explode('|', Crypt::decryptString($token), 2) + [1 => 0]);
        } catch (DecryptException) {
            return false;
        }

        // Een formulier dat langer dan een dag openstaat, krijgt gewoon een nieuwe som.
        return (int) $answer === $correct && now()->timestamp - $createdAt < 86400;
    }

    /**
     * Inhoud die een mens niet invult: een willekeurige naam als "rGqFvXbLwP", een link of e-mailadres in een
     * naamveld, of een tekst die één lange letterbrij is of vol links staat. Bewust voorzichtig, zodat namen als
     * McDonald of DeLaCruz en een motivatie met een LinkedIn-link er gewoon door komen.
     *
     * @param  array<int, mixed>  $names
     */
    public static function looksLikeSpam(array $names, ?string $text = null): bool
    {
        foreach ($names as $name) {
            $name = is_string($name) ? $name : '';

            if (preg_match('~https?://|www\.|@~i', $name)) {
                return true;
            }

            foreach (preg_split('/[\s\-]+/u', $name) ?: [] as $word) {
                // Drie of meer keer kleine letter gevolgd door hoofdletter binnen één woord.
                if (preg_match_all('/\p{Ll}\p{Lu}/u', $word) >= 3) {
                    return true;
                }
            }
        }

        $text = trim((string) $text);
        if ($text === '') {
            return false;
        }

        return preg_match('/^[A-Za-z0-9]{20,}$/', $text) === 1
            || preg_match('~\[url[=\]]|<a\s~i', $text) === 1
            || preg_match_all('~https?://~i', $text) >= 3;
    }
}
