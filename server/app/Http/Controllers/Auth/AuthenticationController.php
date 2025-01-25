<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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

        // find Existing
        $user->tokens()->where('name', 'AppToken')->delete();

        // Token
        $token = $user->createToken('AppToken')->plainTextToken;

        // Encrypt the token before sending it to the frontend
        // $token = Crypt::encryptString($token);

        // Return the encrypted token
        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    /** Show self to Authenticated User */
    public function show(Request $request)
    {
        return response()->json($request->user());
    }

    /** Update Token for Authenticated User */
    public function update(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return $user->createToken($user->name)->plainTextToken;
    }

    /** Logout the authenticated user */
    public function destroy(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Successfully logged out!',
        ]);
    }
}
