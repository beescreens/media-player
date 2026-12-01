<?php

use App\Http\Controllers\EduIdController;
use App\Http\Controllers\GitHubController;
use App\Http\Controllers\LogoutController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::home')->name('home');

Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::login')->name('login');

    Route::get('/auth/eduid', [EduIdController::class, 'redirect'])->name('eduid.redirect');
    Route::get('/auth/eduid/callback', [EduIdController::class, 'callback'])->name('eduid.callback');

    Route::get('/auth/github', [GitHubController::class, 'redirect'])->name('github.redirect');
    Route::get('/auth/github/callback', [GitHubController::class, 'callback'])->name('github.callback');
});

Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

Route::livewire('/admin/users', 'pages::admin.users')
    ->middleware(['auth', 'can:viewAny,'.User::class])
    ->name('admin.users');

Route::middleware('guest')->group(function () {
    Route::get('/auth/eduid', [EduIdController::class, 'redirect'])->name('login');
    Route::get('/auth/eduid/callback', [EduIdController::class, 'callback'])->name('eduid.callback');
});
