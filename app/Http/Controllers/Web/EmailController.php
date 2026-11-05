<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Email: confirming the address after signing up, and resetting a
 * forgotten password with a link. Mail settings come from .env (MAIL_*);
 * if sending fails, people are told and can try again — signing up never
 * breaks because of it.
 */
class EmailController extends Controller
{
    public function notice(Request $request)
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('home')
            : view('auth.verify-email');
    }

    /**
     * The link in the email. It's signed, so it works without being logged
     * in — people often open it in their mail app's browser.
     */
    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return Auth::id() === $user->id
            ? redirect()->route('home')->with('status', __('Thank you — your email is confirmed.'))
            : redirect()->route('login')->with('status', __('Your email is confirmed. Log in to continue.'));
    }

    public function resend(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        $sent = rescue(fn () => $user->sendEmailVerificationNotification() ?? true, false);

        return back()->with($sent ? 'status' : 'mail_error', $sent
            ? __('We sent a new link to :email.', ['email' => $user->email])
            : __('We couldn\'t send the email just now. Please try again in a few minutes.'));
    }

    /** Fix a mistyped email before it's confirmed, and send the link to the new one. */
    public function changeEmail(Request $request)
    {
        $user = $request->user();
        abort_if($user->hasVerifiedEmail(), 403);

        $data = $request->validate(['email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id]]);

        $user->forceFill(['email' => $data['email'], 'email_verified_at' => null])->save();

        return $this->resend($request);
    }

    public function forgotForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $sent = rescue(fn () => Password::sendResetLink(['email' => $data['email']]), false);

        if ($sent === false) {
            return back()->withInput()->with('mail_error', __('We couldn\'t send the email just now. Please try again in a few minutes.'));
        }

        if ($sent === Password::RESET_THROTTLED) {
            return back()->withInput()->withErrors(['email' => __('passwords.throttled')]);
        }

        // The same answer whether or not the email has an account, so nobody can probe for accounts.
        return back()->with('status', __('If an account uses :email, we\'ve sent it a link to choose a new password.', ['email' => $data['email']]));
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            // A reset link proves they own the email.
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __('Your password has been changed. Log in with your new password.'))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
