<?php

use App\Http\Controllers\EduIdController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::home')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/auth/eduid', [EduIdController::class, 'redirect'])->name('login');
    Route::get('/auth/eduid/callback', [EduIdController::class, 'callback'])->name('eduid.callback');
});

Route::post('/logout', [EduIdController::class, 'logout'])->middleware('auth')->name('logout');
