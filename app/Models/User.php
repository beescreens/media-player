<?php

namespace App\Models;

use App\Enums\AuthProvider;
use App\Enums\WorkspaceRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The administrator flag is not fillable: it is only set by the
 * user:grant-admin and user:revoke-admin commands and the users page. Neither is
 * the current workspace, set by switchToWorkspace().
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
     * Get the workspaces the user is a member of, with their role.
     *
     * @return BelongsToMany<Workspace, $this, Membership>
     */
    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_user')
            ->using(Membership::class)
            ->as('membership')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Determine whether the user is a member of a workspace with the given
     * name, ignoring case and extra whitespace. Duplicate names are allowed:
     * this only serves to warn the user.
     */
    public function hasWorkspaceNamed(string $name, ?Workspace $except = null): bool
    {
        $name = Str::squish($name);

        if ($name === '') {
            return false;
        }

        return $this->workspaces()
            ->whereRaw('lower(workspaces.name) = ?', [mb_strtolower($name)])
            ->when($except, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->exists();
    }

    /**
     * Get the user's personal workspace.
     *
     * @return HasOne<Workspace, $this>
     */
    public function personalWorkspace(): HasOne
    {
        return $this->hasOne(Workspace::class, 'personal_user_id');
    }

    /**
     * Get the user's personal workspace, creating it (with the user as its
     * only owner) when they do not have one yet.
     */
    public function ensurePersonalWorkspace(): Workspace
    {
        if ($this->personalWorkspace !== null) {
            return $this->personalWorkspace;
        }

        $workspace = DB::transaction(function (): Workspace {
            $workspace = (new Workspace)->forceFill(['personal_user_id' => $this->getKey()]);
            $workspace->save();
            $workspace->members()->attach($this, ['role' => WorkspaceRole::Owner]);

            return $workspace;
        });

        $this->setRelation('personalWorkspace', $workspace);

        return $workspace;
    }

    /**
     * Get the workspace the user is working in: the last one they opened, or
     * their personal one when there is none or they are no longer a member of it.
     */
    public function currentWorkspace(): Workspace
    {
        $workspace = $this->current_workspace_id === null ? null : $this->workspaces()->find($this->current_workspace_id);

        return $workspace ?? $this->ensurePersonalWorkspace();
    }

    /**
     * Make the workspace the user's current one. Workspaces they are not a
     * member of, which site administrators can open, are ignored.
     */
    public function switchToWorkspace(Workspace $workspace): void
    {
        if ($this->current_workspace_id === $workspace->getKey() || ! $workspace->hasMember($this)) {
            return;
        }

        $this->forceFill(['current_workspace_id' => $workspace->getKey()])->save();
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
            'is_admin' => 'boolean',
        ];
    }
}
