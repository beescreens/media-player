<?php

namespace App\Http\Controllers;

use App\Enums\AuthProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    /**
     * Sign out of the application, then end the Switch edu-ID session for
     * edu-ID users. GitHub offers no way to end its session, so GitHub users
     * return home.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $provider = $request->user()->provider;
        $idToken = $request->session()->get('eduid_id_token');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($provider !== AuthProvider::EduId) {
            return to_route('home');
        }

        $query = http_build_query(array_filter([
            'id_token_hint' => $idToken,
            'client_id' => config('services.eduid.client_id'),
            'post_logout_redirect_uri' => route('home'),
        ]));

        return redirect()->away("{$this->eduIdEndSessionUrl()}?{$query}");
    }

    private function eduIdEndSessionUrl(): string
    {
        $host = config('services.eduid.use_test_idp') ? 'login.test.eduid.ch' : 'login.eduid.ch';

        return "https://{$host}/idp/profile/oidc/end-session";
    }
}
