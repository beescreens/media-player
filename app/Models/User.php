<?php

namespace App\Models;

use App\Enums\AuthProvider;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * The role is not fillable: it is only set by the user:set-role command.
 */
#[Fillable(['provider', 'provider_id', 'name', 'email'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Determine whether the user has the given role or a higher one.
     */
    public function hasRole(Role $role): bool
    {
        return $this->role?->isAtLeast($role) ?? false;
    }

    /**
     * Get the name to display for the user.
     */
    public function displayName(): string
    {
        return $this->name ?? $this->email ?? $this->provider_id;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => AuthProvider::class,
            'role' => Role::class,
        ];
    }
}
