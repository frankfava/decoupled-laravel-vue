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
        channels: __DIR__.'/../routes/channels.php',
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

        $middleware->throttleApi('api');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->withSchedule(function (Schedule $schedule) {
        // $schedule->command('sanctum:prune-expired --hours=24')->daily();
    })
    ->create();
