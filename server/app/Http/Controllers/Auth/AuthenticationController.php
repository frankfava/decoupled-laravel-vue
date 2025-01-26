<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\LoginResponse;
use App\Contracts\LogoutResponse;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticationController extends Controller
{
    /** Login the unauthenticated user */
    public function store(Request $request)
    {
        // Validate the incoming credentials
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($request->only(['email', 'password']))) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        /** @var \App\Models\User */
        $user = Auth::user();

        return app(LoginResponse::class, [
            'token' => $user->createLoginToken(),
            'encrypted' => true,
            'message' => 'Login successful',
        ]);
    }

    /** Show self to Authenticated User */
    public function show(Request $request)
    {
        return response()->json($request->user());
    }

    /** Logout the authenticated user */
    public function destroy(Request $request)
    {
        $request->user()->tokens()->where('name', User::LOGIN_TOKEN_NAME)->delete();

        return app(LogoutResponse::class);
    }
}
