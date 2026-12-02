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
    | Chunked uploads
    |--------------------------------------------------------------------------
    |
    | Files are sent in pieces of this many bytes, one request each, so uploads
    | work whatever PHP's "upload_max_filesize" and "post_max_size" are, as long
    | as a piece fits in "post_max_size". Pieces wait in "upload_directory" until
    | the slideshow is saved; abandoned uploads are deleted after a day.
    |
    | Replace with Livewire's chunked uploads once released (see App\Http\Controllers\SlideshowUploadController).
    |
    */

    'upload_chunk_size' => 1024 * 1024,

    'upload_directory' => 'slideshow-uploads',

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
