<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use Database\Factories\WorkspaceFactory;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * A group of members sharing resources. Every user also has a personal
 * workspace (`personal_user_id`), of which they are the only member.
 *
 * Neither `personal_user_id` nor `invitation_token` is fillable: they are set
 * by ensurePersonalWorkspace() and the invitation link methods.
 */
#[Fillable(['name'])]
class Workspace extends Model
{
    /**
     * The route key of the signed-in user's own personal workspace.
     */
    public const string PERSONAL_ROUTE_KEY = 'personal';

    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory, HasVersion4Uuids;

    /**
     * Delete the slideshows one by one so their files are removed too: the
     * database alone would delete their rows and leave the files behind.
     */
    protected static function booted(): void
    {
        static::deleting(function (Workspace $workspace): void {
            $workspace->slideshows()->get()->each->delete();
        });
    }

    /**
     * Store the name without leading, trailing or repeated whitespace.
     *
     * @return Attribute<?string, ?string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(set: fn (?string $value): ?string => $value === null ? null : Str::squish($value));
    }

    /**
     * Get the names of the owners who have one, sorted. Emails and provider
     * IDs are never included, so the list can be shown to people outside the workspace.
     *
     * @return array<int, string>
     */
    public function ownerNames(): array
    {
        return $this->owners()->whereNotNull('users.name')->orderBy('users.name')->pluck('users.name')->all();
    }

    /**
     * Get the members of the workspace, with their role.
     *
     * @return BelongsToMany<User, $this, Membership>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_user')
            ->using(Membership::class)
            ->as('membership')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Get the owners of the workspace.
     *
     * @return BelongsToMany<User, $this, Membership>
     */
    public function owners(): BelongsToMany
    {
        return $this->members()->wherePivot('role', WorkspaceRole::Owner->value);
    }

    /**
     * Get the pending requests to join the workspace.
     *
     * @return HasMany<WorkspaceJoinRequest, $this>
     */
    public function joinRequests(): HasMany
    {
        return $this->hasMany(WorkspaceJoinRequest::class);
    }

    /**
     * Get the user whose personal workspace this is.
     *
     * @return BelongsTo<User, $this>
     */
    public function personalUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'personal_user_id');
    }

    /**
     * @return HasMany<Slideshow, $this>
     */
    public function slideshows(): HasMany
    {
        return $this->hasMany(Slideshow::class);
    }

    /**
     * Sort the personal workspace first, then the others by name.
     *
     * @param  Builder<Workspace>  $query
     */
    #[Scope]
    protected function personalFirst(Builder $query): void
    {
        $query->orderByRaw('personal_user_id is null')->orderBy('name');
    }

    /**
     * Keep the workspaces anyone can open: the shared ones with public slideshows to play.
     *
     * @param  Builder<Workspace>  $query
     */
    #[Scope]
    protected function openToVisitors(Builder $query): void
    {
        $query->whereNull('personal_user_id')->whereHas('slideshows', fn (Builder $query) => $query->listedPublicly());
    }

    /**
     * Determine whether this is the personal workspace of a user.
     */
    public function isPersonal(): bool
    {
        return $this->personal_user_id !== null;
    }

    /**
     * Get the name to display, translated for personal workspaces.
     */
    public function displayName(): string
    {
        return $this->isPersonal() ? __('ui.workspaces.personal') : (string) $this->name;
    }

    /**
     * Get the role of the given user in the workspace, or null if they are not a member.
     */
    public function roleOf(User $user): ?WorkspaceRole
    {
        return $this->members()->whereKey($user->getKey())->first()?->membership->role;
    }

    /**
     * Determine whether the given user is a member of the workspace.
     */
    public function hasMember(User $user): bool
    {
        return $this->roleOf($user) !== null;
    }

    /**
     * Determine whether the given user is an owner of the workspace.
     */
    public function hasOwner(User $user): bool
    {
        return $this->roleOf($user) === WorkspaceRole::Owner;
    }

    /**
     * Determine whether the given user is the only owner of the workspace.
     */
    public function isLastOwner(User $user): bool
    {
        return $this->hasOwner($user) && $this->owners()->count() === 1;
    }

    /**
     * Enable the invitation link with a new token. Any previous link stops working.
     */
    public function enableInvitationLink(): void
    {
        $this->forceFill(['invitation_token' => Str::random(40)])->save();
    }

    /**
     * Disable the invitation link.
     */
    public function disableInvitationLink(): void
    {
        $this->forceFill(['invitation_token' => null])->save();
    }

    /**
     * Get the route key: the signed-in user's own personal workspace is always
     * reached through the same alias; other workspaces through their UUID.
     */
    public function getRouteKey(): mixed
    {
        if ($this->isPersonal() && $this->personal_user_id === Auth::id()) {
            return self::PERSONAL_ROUTE_KEY;
        }

        return parent::getRouteKey();
    }

    /**
     * Retrieve the workspace for a bound value, resolving the alias to the
     * signed-in user's own personal workspace. Guests sign in first.
     *
     * @param  mixed  $value
     * @param  string|null  $field
     */
    public function resolveRouteBinding($value, $field = null): ?self
    {
        if ($value === self::PERSONAL_ROUTE_KEY) {
            $user = Auth::user() ?? throw new AuthenticationException;

            return $user->personalWorkspace ?? throw (new ModelNotFoundException)->setModel(self::class, [$value]);
        }

        return parent::resolveRouteBinding($value, $field);
    }
}
