<?php

namespace App\Listeners;

use App\Enums\AuthProvider;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Remember in a cookie how the browser last signed in ("eduid" or "github"),
 * so the sign-in page offers that provider first. Signing out keeps the
 * provider but adds ":signed_out": a guest whose cookie lacks it lost their
 * session by inactivity, and the sign-in page tells them so.
 */
class RememberLastSignIn
{
    public const string COOKIE = 'last_sign_in';

    private const string SIGNED_OUT = ':signed_out';

    /**
     * Keep the cookie for about a year, long after the session itself.
     */
    private const int MINUTES = 60 * 24 * 365;

    public function handleLogin(Login $event): void
    {
        Cookie::queue(self::COOKIE, $event->user->provider->value, self::MINUTES);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user === null) {
            return;
        }

        Cookie::queue(self::COOKIE, $event->user->provider->value.self::SIGNED_OUT, self::MINUTES);
    }

    /**
     * Get the provider the browser last signed in with, if any.
     */
    public static function provider(Request $request): ?AuthProvider
    {
        return AuthProvider::tryFrom(str((string) $request->cookie(self::COOKIE))->before(self::SIGNED_OUT)->toString());
    }

    /**
     * Determine whether the browser lost its session by inactivity: it signed in and never signed out.
     */
    public static function sessionExpired(Request $request): bool
    {
        return self::provider($request) !== null && ! str_ends_with((string) $request->cookie(self::COOKIE), self::SIGNED_OUT);
    }
}
