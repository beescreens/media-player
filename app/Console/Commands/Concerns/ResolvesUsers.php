<?php

namespace App\Console\Commands\Concerns;

use App\Models\User;

trait ResolvesUsers
{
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
            $this->components->error("No user found for [{$identifier}]. Users must sign in once before they can be made an administrator.");
        }

        return $user;
    }

}
