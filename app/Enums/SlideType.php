<?php

namespace App\Enums;

/**
 * The kind of media a slide shows.
 */
enum SlideType: string
{
    case Image = 'image';
    case Video = 'video';
}
