<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class DecryptToken
{
    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Check if the token exists in the request
        if ($request->bearerToken() && $request->hasHeader('TOKEN-ENCRYPTED')) {
            try {
                // Decrypt the token
                $decryptedToken = Crypt::decryptString($request->bearerToken());

                // Set the decrypted token in the request authorization header
                $request->headers->set('Authorization', 'Bearer '.$decryptedToken);
            } catch (\Exception $e) {
                // Return error if decryption fails
                return response()->json(['message' => 'Invalid or expired token'], 401);
            }
        }

        return $next($request);
    }
}
