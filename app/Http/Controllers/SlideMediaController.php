<?php

namespace App\Http\Controllers;

use App\Models\Slide;
use App\Models\Slideshow;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serve the file of a slide to the people who can play its slideshow. The
 * response supports range requests, which browsers need to play videos.
 */
class SlideMediaController extends Controller
{
    public function __invoke(Slideshow $slideshow, Slide $slide): BinaryFileResponse
    {
        Gate::authorize('play', $slideshow);

        $disk = Storage::disk(config('slideshows.disk'));

        abort_unless($disk->exists($slide->path), 404);

        return response()->file($disk->path($slide->path), [
            'Content-Type' => $slide->mime_type,
            'Cache-Control' => $slideshow->visibility->isShared() ? 'public, max-age=86400' : 'private, max-age=86400',
        ]);
    }
}
