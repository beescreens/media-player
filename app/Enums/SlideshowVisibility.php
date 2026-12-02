<?php

namespace App\Enums;

/**
 * Who can play a slideshow. Members of its workspace (and site administrators) can always play it.
 */
enum SlideshowVisibility: string
{
    /** Only members of the workspace. */
    case Private = 'private';

    /** Anyone with its link, without signing in; listed nowhere. */
    case Link = 'link';

    /** Anyone, without signing in; listed on the public slideshows page. */
    case Public = 'public';

    /**
     * Determine whether people outside the workspace can play the slideshow.
     */
    public function isShared(): bool
    {
        return $this !== self::Private;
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
