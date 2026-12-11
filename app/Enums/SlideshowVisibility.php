<?php

namespace App\Enums;

use App\Models\Workspace;

/**
 * Who can play a slideshow. Members of its workspace (and site administrators) can always play it.
 */
enum SlideshowVisibility: string
{
    /** Only members of the workspace. */
    case Private = 'private';

    /** Anyone with its link, without signing in; listed nowhere. */
    case Link = 'link';

    /** Anyone, without signing in; listed on the page of its workspace, which has to be a shared one. */
    case Public = 'public';

    /**
     * Determine whether people outside the workspace can play the slideshow.
     */
    public function isShared(): bool
    {
        return $this !== self::Private;
    }

    /**
     * Determine whether the slideshows of the workspace can have this visibility. Personal workspaces
     * are never open to visitors, so nothing can be listed publicly there.
     */
    public function isAvailableIn(Workspace $workspace): bool
    {
        return $this !== self::Public || ! $workspace->isPersonal();
    }

    public function label(): string
    {
        return __('ui.slideshows.visibility.options.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('ui.slideshows.visibility.options.'.$this->value.'.description');
    }
}
