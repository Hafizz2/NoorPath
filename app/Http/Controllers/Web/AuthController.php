<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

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
            'password' => ['required', 'string', 'min:8'],
            'journey_stage' => ['nullable', 'in:new,learning,while'],
            'terms' => ['accepted'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'locale' => config('cms.default_locale'),
            'journey_stage' => $data['journey_stage'] ?? 'new',
            'muslim_since' => now(),
        ]);

        if (($data['journey_stage'] ?? null) === 'while') {
            $this->fastTrackExperiencedUser($user);
        }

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
        $firstPath = \App\Models\Path::orderBy('order')->first();
        if (! $firstPath) {
            return;
        }

        $firstLevel = $firstPath->levels()->orderBy('order')->first();
        if (! $firstLevel) {
            return;
        }

        foreach ($firstLevel->lessons as $lesson) {
            \App\Models\UserLessonProgress::updateOrCreate(
                ['user_id' => $user->id, 'lesson_id' => $lesson->id],
                ['completed_at' => now(), 'quiz_score_percent' => 100, 'quiz_passed' => true],
            );
        }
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
