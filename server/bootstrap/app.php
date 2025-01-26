<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Web
            Route::middleware('web')
                ->group(base_path('routes/web.php'));

            // Api Guest
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            // API - User
            Route::middleware(['api', 'auth:api'])
                ->prefix('api')
                ->group(base_path('routes/api-auth.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {

        // Add Sanctum Middleware
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        // Add Throttle
        $middleware->throttleApi('api');

        // Add Decypt to top of API Group
        $middleware->prependToGroup('api', \App\Http\Middleware\DecryptToken::class);
    })
    ->withSingletons([
        \App\Contracts\LoginResponse::class => \App\Http\Responses\LoginResponse::class,
        \App\Contracts\LogoutResponse::class => \App\Http\Responses\LogoutResponse::class,
    ])

    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->withSchedule(function (Schedule $schedule) {
        // $schedule->command('sanctum:prune-expired --hours=24')->daily();
    })
    ->create();
