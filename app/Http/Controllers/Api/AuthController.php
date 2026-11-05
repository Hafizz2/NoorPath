<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ProfileFields;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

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
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'city_id' => $data['city_id'],
            'muslim_since' => ProfileFields::muslimSince($data),
            'password' => Hash::make($data['password']),
            'locale' => $data['locale'] ?? app()->getLocale(),
        ]);

        rescue(fn () => event(new Registered($user))); // "confirm your email"; never blocks signing up

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($data)) {
            return response()->json(['message' => __('These credentials do not match our records.')], 401);
        }

        $user = User::where('email', $data['email'])->firstOrFail();
        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => __('Logged out.')]);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }
}
