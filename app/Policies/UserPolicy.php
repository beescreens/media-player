<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can list the users and manage their roles.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Administrator);
    }

    /**
     * Determine whether the user can change the role of the given user. Nobody
     * can change their own role, so an administrator cannot demote themselves.
     */
    public function updateRole(User $user, User $model): bool
    {
        return $user->hasRole(Role::Administrator) && $user->isNot($model);
    }
}
