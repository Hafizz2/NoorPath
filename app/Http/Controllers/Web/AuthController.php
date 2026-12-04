<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Path;
use App\Models\User;
use App\Models\UserLessonProgress;
use App\Support\ProfileFields;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            ...ProfileFields::rules(),
            'password' => ['required', 'string', 'min:8'],
            'journey_stage' => ['nullable', 'in:new,learning,while'],
            'terms' => ['accepted'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'city_id' => ProfileFields::cityId($data),
            'password' => Hash::make($data['password']),
            'locale' => app()->getLocale(),
            'journey_stage' => $data['journey_stage'] ?? 'new',
            'muslim_since' => ProfileFields::muslimSince($data),
            'born_muslim' => ProfileFields::bornMuslim($data),
        ]);

        if (($data['journey_stage'] ?? null) === 'while') {
            $this->fastTrackExperiencedUser($user);
        }

        // Sends "confirm your email". If mail is down they can resend later; signing up still works.
        rescue(fn () => event(new Registered($user)));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    /**
     * "I have been Muslim a while" skips the signup gate straight to level 2:
     * the first chapter's lessons are marked complete so the road picks up
     * from the second chapter instead of the very first steps.
     */
    private function fastTrackExperiencedUser(User $user): void
    {
        $firstPath = Path::orderBy('order')->first();
        if (! $firstPath) {
            return;
        }

        $firstLevel = $firstPath->levels()->orderBy('order')->first();
        if (! $firstLevel) {
            return;
        }

        foreach ($firstLevel->lessons as $lesson) {
            UserLessonProgress::updateOrCreate(
                ['user_id' => $user->id, 'lesson_id' => $lesson->id],
                ['completed_at' => now(), 'quiz_score_percent' => 100, 'quiz_passed' => true],
            );
        }
    }

    public function redirectToGoogle()
    {
        abort_unless(config('services.google.enabled'), 404);

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        abort_unless(config('services.google.enabled'), 404);

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['email' => __('Google sign-in failed. Please try again.')]);
        }

        if (! $googleUser->getEmail()) {
            return redirect()->route('login')->withErrors(['email' => __('Your Google account has no email address.')]);
        }

        $user = User::where('google_id', $googleUser->getId())->first()
            ?? User::where('email', $googleUser->getEmail())->first();

        if ($user) {
            // Link Google to an existing email/password account on first use.
            $user->forceFill([
                'google_id' => $googleUser->getId(),
                'avatar_url' => $user->avatar_url ?? $googleUser->getAvatar(),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        } else {
            $user = User::create([
                'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: strtok($googleUser->getEmail(), '@'),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'avatar_url' => $googleUser->getAvatar(),
                'locale' => app()->getLocale(),
                'journey_stage' => 'new',
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        if (! $user->hasCompletedProfile()) {
            return redirect()->route('profile.complete');
        }

        return redirect()->intended(route('home'));
    }

    public function showCompleteProfile(Request $request)
    {
        if ($request->user()->hasCompletedProfile()) {
            return redirect()->route('home');
        }

        return view('auth.complete-profile');
    }

    /** Profile → edit name, phone, city and shahada date at any time. */
    public function showEditProfile()
    {
        return view('auth.complete-profile', ['editing' => true]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            ...ProfileFields::rules(),
        ]);

        $request->user()->update([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'city_id' => ProfileFields::cityId($data),
            'muslim_since' => ProfileFields::muslimSince($data),
            'born_muslim' => ProfileFields::bornMuslim($data),
        ]);

        return redirect()->route('profile')->with('status', __('Your details are saved.'));
    }

    public function completeProfile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            ...ProfileFields::rules(),
            'journey_stage' => ['nullable', 'in:new,learning,while'],
        ]);

        $user = $request->user();
        $isFirstCompletion = $user->muslim_since === null;

        $user->update([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'city_id' => ProfileFields::cityId($data),
            'journey_stage' => $data['journey_stage'] ?? $user->journey_stage ?? 'new',
            'muslim_since' => ProfileFields::muslimSince($data),
            'born_muslim' => ProfileFields::bornMuslim($data),
        ]);

        if ($isFirstCompletion && ($data['journey_stage'] ?? null) === 'while') {
            $this->fastTrackExperiencedUser($user);
        }

        return redirect()->intended(route('home'));
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($data)) {
            return back()->withErrors(['email' => __('These credentials do not match our records.')])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
