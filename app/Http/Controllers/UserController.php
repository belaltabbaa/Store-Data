<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\RegisterAccountRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class UserController extends Controller
{
    public function register(RegisterAccountRequest $request)
    {
        $user = User::create($request->validated() + ['role' => 'user']);

        return response()->json(['message' => 'تم إنشاء حساب الموظف.', 'User' => $user], 201);
    }

    public function login(LoginRequest $request)
    {
        $request->ensureIsNotRateLimited();
        $user = User::where('username', $request->input('username'))->first();
        if (! $user || ! $user->is_active || ! Hash::check($request->password, $user->password)) {
            RateLimiter::hit($request->throttleKey());

            return response()->json(['message' => trans('auth.failed')], 401);
        }
        RateLimiter::clear($request->throttleKey());
        $token = $user->createToken('Auth_token')->plainTextToken;

        return response()->json(['message' => 'تم تسجيل الدخول.', 'user' => $user, 'token' => $token]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'تم تسجيل الخروج.']);
    }
}
