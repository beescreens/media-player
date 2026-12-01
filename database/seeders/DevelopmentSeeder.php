<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Fake data for local development, run by `composer setup`. These users cannot
 * sign in (they have no real edu-ID or GitHub account): sign in with your own
 * account, then manage them from the users page.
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

        User::factory()->admin()->count(2)->create();
        User::factory()->count(25)->create();
        User::factory()->withGitHub()->count(10)->create();

        // A GitHub account sharing its email with an edu-ID account: they are separate users.
        User::factory()->withGitHub()->create(['name' => 'Test User', 'email' => 'test@example.com']);

        // Users whose name or email edu-ID did not release.
        User::factory()->create(['name' => null]);
        User::factory()->create(['name' => null, 'email' => null]);
    }
}
