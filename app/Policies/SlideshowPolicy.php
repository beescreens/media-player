<?php

namespace App\Policies;

use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;

/**
 * Every member of a workspace manages its slideshows; site administrators can
 * too, as they can open every workspace. Who can play one depends on its visibility.
 */
class SlideshowPolicy
{
    /**
     * Determine whether the user can create slideshows in the workspace.
     */
    public function create(User $user, Workspace $workspace): bool
    {
        return $user->can('view', $workspace);
    }

    /**
     * Determine whether the user can edit the slideshow: its information, slides and order.
     */
    public function update(User $user, Slideshow $slideshow): bool
    {
        return $user->can('view', $slideshow->workspace);
    }

    /**
     * Determine whether the user can delete the slideshow.
     */
    public function delete(User $user, Slideshow $slideshow): bool
    {
        return $user->can('view', $slideshow->workspace);
    }

    /**
     * Determine whether the user, or a guest, can play the slideshow.
     */
    public function play(?User $user, Slideshow $slideshow): bool
    {
        return $slideshow->visibility->isShared() || ($user?->can('view', $slideshow->workspace) ?? false);
    }
}
