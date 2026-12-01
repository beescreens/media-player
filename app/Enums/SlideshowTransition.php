<?php

namespace App\Enums;

/**
 * How the player goes from one slide to the next.
 */
enum SlideshowTransition: string
{
    case Fade = 'fade';
    case Slide = 'slide';
    case None = 'none';

    public function label(): string
    {
        return __('ui.slideshows.transition.options.'.$this->value);
    }
}
