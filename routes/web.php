<?php

use App\Http\Controllers\EduIdController;
use App\Http\Controllers\GitHubController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\SlideMediaController;
use App\Http\Controllers\SlideshowUploadController;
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

    Route::livewire('/workspaces/{workspace}/slideshows/create', 'pages::slideshows.create')
        ->can('view', 'workspace')
        ->name('slideshows.create');

    // Replace with Livewire's chunked uploads once released (see App\Support\SlideshowUploads).
    Route::prefix('/slideshows/{slideshow}/uploads/{upload}')
        ->whereUuid('upload')
        ->can('update', 'slideshow')
        ->group(function () {
            Route::post('/', [SlideshowUploadController::class, 'store'])
                ->middleware('throttle:600,1')
                ->name('slideshows.uploads.store');
            Route::get('/', [SlideshowUploadController::class, 'show'])->name('slideshows.uploads.show');
            Route::delete('/', [SlideshowUploadController::class, 'destroy'])->name('slideshows.uploads.destroy');
        });

    Route::prefix('/slideshows/{slideshow}/settings')
        ->can('update', 'slideshow')
        ->group(function () {
            Route::livewire('/', 'pages::slideshows.settings.general')->name('slideshows.settings');
            Route::livewire('/media', 'pages::slideshows.settings.media')->name('slideshows.settings.media');
            Route::livewire('/order', 'pages::slideshows.settings.order')->name('slideshows.settings.order');
        });
});

Route::livewire('/slideshows', 'pages::slideshows.index')->name('slideshows.index');

Route::livewire('/slideshows/{slideshow}', 'pages::slideshows.show')->name('slideshows.show');

Route::livewire('/slideshows/{slideshow}/play', 'pages::slideshows.play')->name('slideshows.play');

Route::get('/slideshows/{slideshow}/slides/{slide}', SlideMediaController::class)
    ->scopeBindings()
    ->name('slideshows.media');
