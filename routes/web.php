<?php

use App\Http\Controllers\PersonaController;
use Illuminate\Support\Facades\Route;

$usernamePattern = '[A-Za-z0-9][A-Za-z0-9-]{0,38}';

Route::get('/', [PersonaController::class, 'home'])->name('home');

Route::post('/search', [PersonaController::class, 'search'])
    ->middleware('throttle:30,1')
    ->name('search');

Route::get('/u/{username}', [PersonaController::class, 'result'])
    ->where('username', $usernamePattern)
    ->middleware('throttle:30,1')
    ->name('result');

Route::get('/avatar/{username}', [PersonaController::class, 'avatar'])
    ->where('username', $usernamePattern)
    ->name('avatar');
