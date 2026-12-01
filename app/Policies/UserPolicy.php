<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can list the users and choose the administrators.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    /**
     * Determine whether the user can make the given user an administrator or
     * not. Nobody can change their own status, so an administrator cannot
     * remove their own rights.
     */
    public function updateAdmin(User $user, User $model): bool
    {
        return $user->is_admin && $user->isNot($model);
    }
}
