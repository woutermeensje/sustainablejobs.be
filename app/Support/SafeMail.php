<?php

namespace App\Support;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Verstuurt een mail zonder dat een mailstoring de actie van de gebruiker laat mislukken
 * (bijv. aanmelden of reageren). Fouten worden gelogd.
 */
class SafeMail
{
    public static function send(string $to, Mailable $mailable): bool
    {
        try {
            Mail::to($to)->send($mailable);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
