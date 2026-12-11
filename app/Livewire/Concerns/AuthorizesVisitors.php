<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * For the pages that may be open to everyone, depending on what they show. A
 * guest asking for a private one signs in first, then comes back to the same page.
 */
trait AuthorizesVisitors
{
    /**
     * Determine whether the page can be shown; false when the guest is sent to sign in.
     */
    protected function authorizeOrSignIn(string $ability, Model $model): bool
    {
        if (Gate::allows($ability, $model)) {
            return true;
        }

        abort_unless(auth()->guest(), 403);

        session()->put('url.intended', request()->fullUrl());

        $this->redirectRoute('login');

        return false;
    }
}
