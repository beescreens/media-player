<?php

namespace Database\Factories;

use App\Enums\AuthProvider;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider' => AuthProvider::EduId,
            'provider_id' => fake()->unique()->uuid(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
        ];
    }

    /**
     * Configure the model factory: like real users, every user gets a personal workspace.
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (User $user) => $user->ensurePersonalWorkspace());
    }

    /**
     * Indicate that the user signs in with GitHub.
     */
    public function withGitHub(): static
    {
        return $this->state(fn (): array => [
            'provider' => AuthProvider::GitHub,
            'provider_id' => (string) fake()->unique()->randomNumber(8),
        ]);
    }

    /**
     * Indicate that the user is an administrator.
     */
    public function admin(): static
    {
        return $this->state(['is_admin' => true]);
    }
}
