<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ResolvesUsersAndRoles;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:remove-role {user : The ID or email of the user}')]
#[Description('Remove the role of a user')]
class RemoveUserRole extends Command
{
    use ResolvesUsersAndRoles;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = $this->resolveUser();

        if ($user === null) {
            return self::FAILURE;
        }

        $user->forceFill(['role' => null])->save();

        $this->components->info("[{$user->displayName()}] no longer has a role.");

        return self::SUCCESS;
    }
}
