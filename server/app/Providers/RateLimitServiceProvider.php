<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class RateLimitServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        RateLimiter::for(
            name : 'api',
            callback : fn (Request $request) => [
                Limit::perMinute(100, 2)->by($request->user()?->id ?: $request->ip()),
            ]
        );

        RateLimiter::for(
            name : 'authentication',
            callback : fn (Request $request) => [
                Limit::perMinute(4)->by($request->user()?->id ?: $request->ip()),
            ]
        );
    }
}
