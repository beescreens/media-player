<?php

namespace App\Http\Controllers;

use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use SocialiteProviders\Manager\OAuth2\User as EduIdUser;

class EduIdController extends Controller
{
    /**
     * The scope releasing the claims configured for this service in the Switch Resource Registry.
     */
    private const string USERINFO_SCOPE = 'https://eduid.ch/scope/userinfo.read';

    /**
     * Send the user to Switch edu-ID to sign in.
     */
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('eduid')
            ->scopes([self::USERINFO_SCOPE])
            ->enablePKCE()
            ->redirect();
    }

    /**
     * Sign in the user returning from Switch edu-ID, creating their account on first sign-in.
     */
    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return to_route('home')->with('error', __('ui.common.auth.cancelled'));
        }

        try {
            $eduIdUser = Socialite::driver('eduid')->enablePKCE()->user();
        } catch (InvalidStateException|GuzzleException) {
            return to_route('home')->with('error', __('ui.common.auth.failed'));
        }

        $user = User::updateOrCreate(
            ['eduid_sub' => $eduIdUser->getId()],
            ['name' => $this->fullName($eduIdUser), 'email' => $eduIdUser->getEmail()],
        );

        Auth::login($user);

        $request->session()->regenerate();
        $request->session()->put('eduid_id_token', $eduIdUser->id_token);

        return redirect()->intended(route('home'));
    }

    /**
     * Sign out of the application, then end the Switch edu-ID session.
     */
    public function logout(Request $request): RedirectResponse
    {
        $idToken = $request->session()->get('eduid_id_token');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $query = http_build_query(array_filter([
            'id_token_hint' => $idToken,
            'client_id' => config('services.eduid.client_id'),
            'post_logout_redirect_uri' => route('home'),
        ]));

        return redirect()->away("{$this->endSessionUrl()}?{$query}");
    }

    /**
     * Get the full name, or build it from the given name and surname that the
     * Resource Registry releases (it offers no full name).
     */
    private function fullName(EduIdUser $eduIdUser): ?string
    {
        $name = $eduIdUser->getName() ?? trim("{$eduIdUser->first_name} {$eduIdUser->last_name}");

        return $name !== '' ? $name : null;
    }

    private function endSessionUrl(): string
    {
        $host = config('services.eduid.use_test_idp') ? 'login.test.eduid.ch' : 'login.eduid.ch';

        return "https://{$host}/idp/profile/oidc/end-session";
    }
}
