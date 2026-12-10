<?php

namespace App\Livewire\Concerns;

use App\Models\Slideshow;
use Illuminate\Support\Facades\Gate;

/**
 * Let the people allowed by a slideshow's visibility see it. A guest asking
 * for a private slideshow signs in first, then comes back to the same page.
 */
trait AuthorizesSlideshowPlayback
{
    /**
     * Determine whether the page can be shown; false when the guest is sent to sign in.
     */
    protected function authorizePlayback(Slideshow $slideshow): bool
    {
        if (Gate::allows('play', $slideshow)) {
            return true;
        }

        abort_unless(auth()->guest(), 403);

        session()->put('url.intended', request()->fullUrl());

        $this->redirectRoute('login');

        return false;
    }
}
