<?php

namespace App\Models;

use App\Enums\AuthProvider;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * The administrator flag is not fillable: it is only set by the
 * user:grant-admin and user:revoke-admin commands and the users page.
 */
#[Fillable(['provider', 'provider_id', 'name', 'email'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The model's default values, matching the database defaults so that a
     * user created in the current request has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_admin' => false,
    ];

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
            'is_admin' => 'boolean',
        ];
    }
}
