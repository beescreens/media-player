<?php

namespace Database\Factories;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Shared workspaces. Personal workspaces come from User::ensurePersonalWorkspace().
 *
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
        ];
    }

    /**
     * Indicate that the invitation link is enabled.
     */
    public function withInvitationLink(): static
    {
        return $this->state(fn (): array => ['invitation_token' => Str::random(40)]);
    }

    /**
     * Add the given user as an owner.
     */
    public function withOwner(User $user): static
    {
        return $this->hasAttached($user, ['role' => WorkspaceRole::Owner], 'members');
    }

    /**
     * Add the given user as a member.
     */
    public function withMember(User $user): static
    {
        return $this->hasAttached($user, ['role' => WorkspaceRole::Member], 'members');
    }
}
