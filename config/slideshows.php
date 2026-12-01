<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | The disk the slides' files are stored on. The "local" disk is private:
    | files are only served through the player, which checks who may see them.
    |
    */

    'disk' => env('SLIDESHOWS_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Uploads
    |--------------------------------------------------------------------------
    |
    | Maximum sizes in kilobytes, and the accepted file types. Videos are not
    | converted, so only formats browsers play natively are accepted.
    |
    */

    'max_image_size' => 5 * 1024,

    'max_video_size' => 50 * 1024,

    'image_mimes' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],

    'video_mimes' => ['mp4', 'webm'],

    /*
    |--------------------------------------------------------------------------
    | Durations
    |--------------------------------------------------------------------------
    |
    | In seconds. A new slideshow shows images for "image_duration" seconds and
    | plays videos for "video_duration" seconds, or whole when it is null.
    |
    */

    'image_duration' => 10,

    'video_duration' => null,

    'max_duration' => 3600,

];
