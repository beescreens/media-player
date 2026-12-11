<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;

/**
 * Site administrators have the powers of an owner in every workspace, but the
 * rules of personal workspaces and of the last owner apply to them too.
 */
class WorkspacePolicy
{
    /**
     * Determine whether the user can list every workspace.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    /**
     * Determine whether the user can open the workspace.
     */
    public function view(User $user, Workspace $workspace): bool
    {
        return $user->is_admin || $workspace->hasMember($user);
    }

    /**
     * Determine whether the user, or a guest, can open the page of the workspace
     * showing its public slideshows. Personal workspaces have none, so that
     * the slideshows of a person are not gathered in one place.
     */
    public function viewPublicPage(?User $user, Workspace $workspace): bool
    {
        return ($user !== null && $this->view($user, $workspace))
            || Workspace::query()->openToVisitors()->whereKey($workspace->getKey())->exists();
    }

    /**
     * Determine whether the user can open the settings of the workspace. A
     * personal workspace has nothing to set up, so it has no settings page.
     */
    public function viewSettings(User $user, Workspace $workspace): bool
    {
        return ! $workspace->isPersonal() && $this->view($user, $workspace);
    }

    /**
     * Determine whether the user can manage the workspace: rename it, manage its
     * invitation link, join requests and members. Personal workspaces have none of these.
     */
    public function update(User $user, Workspace $workspace): bool
    {
        return ! $workspace->isPersonal() && $this->manages($user, $workspace);
    }

    /**
     * Determine whether the user can delete the workspace.
     */
    public function delete(User $user, Workspace $workspace): bool
    {
        return ! $workspace->isPersonal() && $this->manages($user, $workspace);
    }

    /**
     * Determine whether the user can leave the workspace. The last owner must
     * hand over the workspace first.
     */
    public function leave(User $user, Workspace $workspace): bool
    {
        return ! $workspace->isPersonal()
            && $workspace->hasMember($user)
            && ! $workspace->isLastOwner($user);
    }

    /**
     * Determine whether the user can ask to join the workspace through its invitation link.
     */
    public function requestToJoin(User $user, Workspace $workspace): bool
    {
        return ! $workspace->isPersonal()
            && $workspace->invitation_token !== null
            && ! $workspace->hasMember($user)
            && ! $workspace->joinRequests()->where('user_id', $user->getKey())->exists();
    }

    /**
     * Determine whether the user is an owner of the workspace or a site administrator.
     */
    private function manages(User $user, Workspace $workspace): bool
    {
        return $user->is_admin || $workspace->hasOwner($user);
    }
}
