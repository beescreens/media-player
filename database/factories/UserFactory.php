<?php

namespace Database\Factories;

use App\Enums\AuthProvider;
use App\Enums\Role;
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
     * Indicate that the user signs in with GitHub.
     */
    public function withGitHub(): static
    {
        return $this->state([
            'provider' => AuthProvider::GitHub,
            'provider_id' => (string) fake()->unique()->randomNumber(8),
        ]);
    }

    /**
     * Indicate that the user has the given role.
     */
    public function withRole(Role $role): static
    {
        return $this->state(['role' => $role]);
    }
}
