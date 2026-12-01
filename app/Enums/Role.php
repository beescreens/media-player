<?php

namespace App\Enums;

/**
 * The roles a user can have, from the lowest level to the highest: each role
 * includes the rights of the roles declared before it.
 */
enum Role: string
{
    case Manager = 'manager';
    case Administrator = 'administrator';

    /**
     * Determine whether this role is the given role or a higher one.
     */
    public function isAtLeast(Role $role): bool
    {
        $levels = self::cases();

        return array_search($this, $levels, true) >= array_search($role, $levels, true);
    }
}
