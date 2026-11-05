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
            && ! $request->routeIs('profile.complete', 'profile.complete.store', 'logout', 'locale.update', 'offline', 'account.delete', 'account.destroy', 'verification.*')) {
            return redirect()->guest(route('profile.complete'));
        }

        // Strict mode (cms.require_verified_email): confirm the email first.
        if ($user && config('cms.require_verified_email') && ! $user->canWriteContent() && ! $user->hasVerifiedEmail()
            && ! $request->expectsJson()
            && ! $request->routeIs('verification.*', 'logout', 'locale.update', 'offline', 'account.delete', 'account.destroy', 'profile.complete', 'profile.complete.store')) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
