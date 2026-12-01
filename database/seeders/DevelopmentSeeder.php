<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Fake data for local development, run by `composer setup`. These users cannot
 * sign in (they have no edu-ID account): sign in with an edu-ID test account,
 * then manage them from the users page.
 */
class DevelopmentSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the database with development data.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The development seeder must not run in production.');
        }

        $this->call(DatabaseSeeder::class);

        User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com']);

        User::factory()->withRole(Role::Administrator)->count(2)->create();
        User::factory()->withRole(Role::Manager)->count(5)->create();
        User::factory()->count(30)->create();

        // Users whose name or email edu-ID did not release.
        User::factory()->create(['name' => null]);
        User::factory()->create(['name' => null, 'email' => null]);
    }
}
