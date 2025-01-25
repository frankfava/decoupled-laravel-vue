<?php

use App\Http\Controllers\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/ping/auth', fn () => 'pong')->name('ping.auth');

Route::get('/user', fn (Request $request) => $request->user())->name('user.self');

Route::match(['PUT', 'PATCH'], '/new-token', [Auth\AuthenticationController::class, 'update'])->name('new-token');

Route::delete('/logout', [Auth\AuthenticationController::class, 'destroy'])->name('logout');
