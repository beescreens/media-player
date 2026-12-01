<?php

namespace App\Http\Controllers;

use App\Enums\AuthProvider;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GitHubController extends Controller
{
    /**
     * Send the user to GitHub to sign in.
     */
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('github')->redirect();
    }

    /**
     * Sign in the user returning from GitHub, creating their account on first sign-in.
     */
    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return to_route('login')->with('error', __('ui.common.auth.cancelled'));
        }

        try {
            $gitHubUser = Socialite::driver('github')->user();
        } catch (InvalidStateException|GuzzleException) {
            return to_route('login')->with('error', __('ui.common.auth.failed'));
        }

        $user = User::updateOrCreate(
            ['provider' => AuthProvider::GitHub, 'provider_id' => (string) $gitHubUser->getId()],
            ['name' => $gitHubUser->getName() ?? $gitHubUser->getNickname(), 'email' => $gitHubUser->getEmail()],
        );

        $user->ensurePersonalWorkspace();

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
