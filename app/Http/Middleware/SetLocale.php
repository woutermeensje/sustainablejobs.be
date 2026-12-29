<?php

namespace App\Http\Middleware;

use App\Support\Localization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * De taal volgt uit de URL (/fr/… = Frans), nooit uit de browser, sessie of een cookie: zo ziet Google
 * per URL altijd dezelfde taal. Een POST met _locale (zie Localization::formField()) blijft in die taal.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Localization::fromPath($request->path());

        $posted = $request->input(Localization::INPUT);
        if (! $request->isMethod('GET') && in_array($posted, Localization::supported(), true)) {
            $locale = $posted;
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
