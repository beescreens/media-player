<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ResolvesUsers;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:revoke-admin {user : The ID or email of the user}')]
#[Description('Remove the administrator rights of a user')]
class RevokeAdmin extends Command
{
    use ResolvesUsers;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = $this->resolveUser();

        if ($user === null) {
            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => false])->save();

        $this->components->info("[{$user->displayName()}] is no longer an administrator.");

        return self::SUCCESS;
    }
}
