<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->query('locale', $request->user()?->locale);

        if (in_array($locale, config('cms.locales'), true)) {
            app()->setLocale($locale);
        } else {
            app()->setLocale(config('cms.default_locale'));
        }

        return $next($request);
    }
}
