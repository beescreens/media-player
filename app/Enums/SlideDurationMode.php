<?php

namespace App\Enums;

/**
 * How long a slide is shown.
 */
enum SlideDurationMode: string
{
    /** The slideshow's default duration for its type. */
    case Default = 'default';

    /** The slide's own number of seconds. */
    case Custom = 'custom';

    /** The whole video, until it ends (videos only). */
    case Full = 'full';
}
