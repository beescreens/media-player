<?php

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DevelopmentSeeder;

test('the development seeder creates users with every role and without one', function () {
    $this->seed(DevelopmentSeeder::class);

    foreach (Role::cases() as $role) {
        expect(User::where('role', $role)->exists())->toBeTrue();
    }

    expect(User::whereNull('role')->exists())->toBeTrue()
        ->and(User::count())->toBeGreaterThan(25)
        ->and(User::whereNull('name')->exists())->toBeTrue();
});

test('the development seeder refuses to run in production', function () {
    $this->app['env'] = 'production';

    expect(fn () => app(DevelopmentSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'must not run in production');

    expect(User::count())->toBe(0);
});
