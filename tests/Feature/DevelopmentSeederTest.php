<?php

use App\Enums\AuthProvider;
use App\Models\User;
use Database\Seeders\DevelopmentSeeder;

test('the development seeder creates administrators, other users and users of every provider', function () {
    $this->seed(DevelopmentSeeder::class);

    foreach (AuthProvider::cases() as $provider) {
        expect(User::where('provider', $provider)->exists())->toBeTrue();
    }

    expect(User::where('is_admin', true)->exists())->toBeTrue()
        ->and(User::where('is_admin', false)->exists())->toBeTrue()
        ->and(User::count())->toBeGreaterThan(25)
        ->and(User::whereNull('name')->exists())->toBeTrue();
});

test('the development seeder refuses to run in production', function () {
    $this->app['env'] = 'production';

    expect(fn () => app(DevelopmentSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'must not run in production');

    expect(User::count())->toBe(0);
});
