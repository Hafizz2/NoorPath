<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * "Delete my account" — in the app (Profile) and as the public web page app
 * stores ask for. Learners confirm by typing their email; it happens at once.
 * Staff accounts are removed by an admin in the admin panel instead.
 */
class AccountController extends Controller
{
    public function show(Request $request)
    {
        // "Log in to continue" from the public page comes back here afterwards.
        if (! $request->user() && $request->boolean('login')) {
            return redirect()->guest(route('login'));
        }

        return view('auth.delete-account');
    }

    public function destroy(Request $request)
    {
        $user = $request->user();

        if ($user->canWriteContent()) {
            return back()->withErrors(['confirm' => __('Team accounts are removed by an admin in the admin panel.')]);
        }

        $request->validate(['confirm' => ['required', 'string', $this->matchesEmail($user)]]);

        Auth::logout();
        $user->deleteAccount();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('account.delete')->with('deleted', true);
    }

    /** The app's API version (the Android app's settings). */
    public function destroyFromApi(Request $request)
    {
        $user = $request->user();
        abort_if($user->canWriteContent(), 403, __('Team accounts are removed by an admin in the admin panel.'));

        $request->validate(['confirm' => ['required', 'string', $this->matchesEmail($user)]]);

        $user->deleteAccount();

        return response()->json(['deleted' => true]);
    }

    private function matchesEmail(User $user): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($user) {
            if (mb_strtolower(trim((string) $value)) !== mb_strtolower($user->email)) {
                $fail(__('Type your email exactly as shown to confirm.'));
            }
        };
    }
}
