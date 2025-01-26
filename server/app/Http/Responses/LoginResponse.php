<?php

namespace App\Http\Responses;

use App\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Support\Facades\Crypt;
use Laravel\Sanctum\NewAccessToken;

class LoginResponse implements LoginResponseContract
{
    public function __construct(
        readonly protected string|NewAccessToken $token,
        readonly protected bool $encrypted = true,
        readonly protected ?string $message = null
    ) {}

    /**
     * Create an HTTP response that represents the object.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function toResponse($request)
    {
        $token = $this->token instanceof NewAccessToken ? $this->token->plainTextToken : $this->token;
        if ($this->encrypted) {
            $token = Crypt::encryptString($token);
        }

        $payload = [
            'user' => $request->user(),
            'token' => $token,
            'token_is_encrypted' => $this->encrypted,
            'message' => $this->message,
        ];

        return $request->wantsJson()
            ? response()->json($payload, 200)
            : redirect()->intended('/');
    }
}
