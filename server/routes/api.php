<?php

use App\Http\Controllers\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/ping/guest', fn () => 'pong')->name('ping.guest');

Route::post('/login', [Auth\AuthenticationController::class, 'store'])->name('login');

Route::post('/register', [Auth\RegistrationController::class, 'store'])->name('register');
