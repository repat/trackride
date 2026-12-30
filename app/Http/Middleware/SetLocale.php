<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Locale precedence: session (dropdown) → authenticated user's stored
     * locale → their company's locale → Accept-Language (API clients) →
     * configured default. Only de/en are supported in this release line.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('locale');

        $user = $request->user();
        if (! $locale && $user !== null) {
            $locale = $user->locale ?: $user->company?->locale;
        }

        if (! $locale && $request->is('api/*')) {
            $acceptLanguage = (string) $request->header('Accept-Language', '');
            if (str_starts_with(strtolower($acceptLanguage), 'de')) {
                $locale = 'de';
            } elseif (str_starts_with(strtolower($acceptLanguage), 'en')) {
                $locale = 'en';
            }
        }

        if (! in_array($locale, ['de', 'en'], true)) {
            $locale = config('app.locale', 'de');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
