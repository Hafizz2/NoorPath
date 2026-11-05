<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signed-in users without phone, city and time-in-Islam (e.g. fresh Google
 * sign-ups, or accounts made before those fields existed) are sent to the
 * "a few details" page before they can use the rest of the web app.
 */
class EnsureProfileIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->canWriteContent() && ! $user->hasCompletedProfile() && ! $request->expectsJson()
            && ! $request->routeIs('profile.complete', 'profile.complete.store', 'logout', 'locale.update', 'offline')) {
            return redirect()->guest(route('profile.complete'));
        }

        return $next($request);
    }
}
