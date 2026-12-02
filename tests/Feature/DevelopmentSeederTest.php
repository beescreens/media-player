<?php

use App\Enums\AuthProvider;
use App\Enums\SlideshowVisibility;
use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceJoinRequest;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Support\Facades\Storage;

test('the development seeder creates administrators, other users and users of every provider', function () {
    Storage::fake(config('slideshows.disk'));

    $this->seed(DevelopmentSeeder::class);

    foreach (AuthProvider::cases() as $provider) {
        expect(User::where('provider', $provider)->exists())->toBeTrue();
    }

    expect(User::where('is_admin', true)->exists())->toBeTrue()
        ->and(User::where('is_admin', false)->exists())->toBeTrue()
        ->and(User::count())->toBeGreaterThan(25)
        ->and(User::whereNull('name')->exists())->toBeTrue();

    expect(User::doesntHave('personalWorkspace')->exists())->toBeFalse()
        ->and(Workspace::whereNull('personal_user_id')->count())->toBe(3)
        ->and(Workspace::whereNotNull('invitation_token')->count())->toBe(1)
        ->and(WorkspaceJoinRequest::count())->toBe(2);

    foreach (SlideshowVisibility::cases() as $visibility) {
        expect(Slideshow::where('visibility', $visibility)->has('slides', 4)->exists())->toBeTrue();
    }

    foreach (Slideshow::first()->slides as $slide) {
        Storage::disk(config('slideshows.disk'))->assertExists($slide->path);
    }
});

test('the development seeder refuses to run in production', function () {
    $this->app['env'] = 'production';

    expect(fn () => app(DevelopmentSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'must not run in production');

    expect(User::count())->toBe(0);
});
