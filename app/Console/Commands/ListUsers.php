<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:list')]
#[Description('List the users and their role')]
class ListUsers extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $users = User::orderBy('id')->get();

        if ($users->isEmpty()) {
            $this->components->info('No users yet. Users are created when they first sign in.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Provider', 'Name', 'Email', 'Role'],
            $users->map(fn (User $user): array => [
                $user->id,
                $user->provider->label(),
                $user->name,
                $user->email,
                $user->role?->value,
            ]),
        );

        return self::SUCCESS;
    }
}
