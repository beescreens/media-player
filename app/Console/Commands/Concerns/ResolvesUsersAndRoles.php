<?php

namespace App\Console\Commands\Concerns;

use App\Enums\Role;
use App\Models\User;

use function Laravel\Prompts\select;

trait ResolvesUsersAndRoles
{
    /**
     * Prompt for the role when it is not given, offering the defined roles.
     *
     * @return array<string, callable(): string>
     */
    protected function promptForMissingArgumentsUsing(): array
    {
        return [
            'role' => fn (): string => select(
                label: 'Which role?',
                options: array_column(Role::cases(), 'value'),
            ),
        ];
    }

    /**
     * Find the user from the given ID or email, reporting why when it cannot.
     */
    private function resolveUser(): ?User
    {
        $identifier = (string) $this->argument('user');

        if (ctype_digit($identifier)) {
            $user = User::find((int) $identifier);
        } else {
            $users = User::where('email', $identifier)->limit(2)->get();

            if ($users->count() > 1) {
                $this->components->error("Several users have the email [{$identifier}]: use their ID (see user:list).");

                return null;
            }

            $user = $users->first();
        }

        if ($user === null) {
            $this->components->error("No user found for [{$identifier}]. Users must sign in once before they can be given a role.");
        }

        return $user;
    }

    /**
     * Find the given role, reporting the valid roles when it is unknown.
     */
    private function resolveRole(): ?Role
    {
        $role = Role::tryFrom((string) $this->argument('role'));

        if ($role === null) {
            $validRoles = implode(', ', array_column(Role::cases(), 'value'));

            $this->components->error("Unknown role [{$this->argument('role')}]. Valid roles: {$validRoles}.");
        }

        return $role;
    }
}
