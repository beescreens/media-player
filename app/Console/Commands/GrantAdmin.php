<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ResolvesUsers;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:grant-admin {user : The ID or email of the user}')]
#[Description('Make a user an administrator')]
class GrantAdmin extends Command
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

        $user->forceFill(['is_admin' => true])->save();

        $this->components->info("[{$user->displayName()}] is now an administrator.");

        return self::SUCCESS;
    }
}
