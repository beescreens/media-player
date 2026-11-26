<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ResolvesUsersAndRoles;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;

#[Signature('user:set-role {user : The ID or email of the user} {role : The role to give, replacing the current one}')]
#[Description('Set the role of a user')]
class SetUserRole extends Command implements PromptsForMissingInput
{
    use ResolvesUsersAndRoles;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = $this->resolveUser();
        $role = $this->resolveRole();

        if ($user === null || $role === null) {
            return self::FAILURE;
        }

        $user->forceFill(['role' => $role])->save();

        $this->components->info("[{$user->displayName()}] now has the role [{$role->value}].");

        return self::SUCCESS;
    }
}
