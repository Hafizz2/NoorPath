<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the language for web pages and the API, in this order:
 * ?locale= (API clients), the signed-in user's choice, the guest's choice
 * kept in the session, then the app default (Amharic).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $candidates = [
            $request->query('locale'),
            $request->user()?->locale,
            $request->hasSession() ? $request->session()->get('locale') : null,
        ];

        $locale = collect($candidates)->first(fn ($code) => self::isSupported($code))
            ?? config('cms.default_locale');

        app()->setLocale($locale);

        return $next($request);
    }

    public static function isSupported(?string $locale): bool
    {
        return $locale !== null && in_array($locale, config('cms.locales'), true);
    }
}
