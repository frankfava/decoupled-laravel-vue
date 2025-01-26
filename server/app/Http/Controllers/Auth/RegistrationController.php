<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\LoginResponse;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegistrationController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'min:3', 'max:50'],
            'last_name' => ['required', 'string', 'min:3', 'max:50'],
            'email' => ['required', 'unique:users,email'],
            'password' => ['required', new Password(8), 'confirmed'],
        ]);

        $user = User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $request->setUserResolver(fn () => $user);

        return app(LoginResponse::class, [
            'token' => $user->createLoginToken(),
            'encrypted' => true,
            'message' => 'User Registered successfully',
        ]);
    }
}
