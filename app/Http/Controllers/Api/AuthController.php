<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\LearnerState;
use App\Support\ProfileFields;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Token sign-in for the phone app (Sanctum). The web app signs in with its
 * session instead; both use the same accounts, so progress is shared.
 * Login and sign-up answer with the token and the learner's whole state.
 */
class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            ...ProfileFields::rules(),
            'password' => ['required', 'string', 'min:8'],
            'locale' => ['nullable', Rule::in(config('cms.locales'))],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'city_id' => ProfileFields::cityId($data),
            'muslim_since' => ProfileFields::muslimSince($data),
            'born_muslim' => ProfileFields::bornMuslim($data),
            'password' => Hash::make($data['password']),
            'locale' => $data['locale'] ?? app()->getLocale(),
        ]);

        rescue(fn () => event(new Registered($user))); // "confirm your email"; never blocks signing up

        $token = $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
            'state' => LearnerState::for($user),
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password']])) {
            return response()->json(['message' => __('These credentials do not match our records.')], 401);
        }

        $user = User::where('email', $data['email'])->firstOrFail();
        $token = $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
            'state' => LearnerState::for($user),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => __('Logged out.')]);
    }

    /** "Edit my details" in the app: the same fields and rules as the web form. */
    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            ...ProfileFields::rules(),
        ]);

        $user = $request->user();
        $user->update([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'city_id' => ProfileFields::cityId($data),
            'muslim_since' => ProfileFields::muslimSince($data),
            'born_muslim' => ProfileFields::bornMuslim($data),
        ]);

        return response()->json(['user' => LearnerState::user($user->refresh())]);
    }

    /** The signed-in learner and everything the phone keeps about them (see LearnerState). */
    public function me(Request $request)
    {
        return response()->json(LearnerState::for($request->user()));
    }
}
