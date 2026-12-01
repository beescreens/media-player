<?php

use App\Http\Controllers\EduIdController;
use App\Http\Controllers\GitHubController;
use App\Http\Controllers\LogoutController;
use App\Models\User;
use App\Models\Workspace;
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

Route::livewire('/admin/workspaces', 'pages::admin.workspaces')
    ->middleware(['auth', 'can:viewAny,'.Workspace::class])
    ->name('admin.workspaces');

Route::middleware('auth')->group(function () {
    Route::livewire('/workspaces', 'pages::workspaces.index')->name('workspaces.index');

    Route::livewire('/workspaces/{workspace}', 'pages::workspaces.show')
        ->can('view', 'workspace')
        ->name('workspaces.show');

    Route::livewire('/workspaces/{workspace}/settings', 'pages::workspaces.settings.general')
        ->can('viewSettings', 'workspace')
        ->name('workspaces.settings');

    Route::livewire('/workspaces/{workspace}/settings/members', 'pages::workspaces.settings.members')
        ->can('viewSettings', 'workspace')
        ->name('workspaces.settings.members');

    Route::livewire('/join/{token}', 'pages::workspaces.join')->name('workspaces.join');
});
