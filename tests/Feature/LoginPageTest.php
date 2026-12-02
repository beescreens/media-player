<?php

use App\Listeners\RememberLastSignIn;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

test('guests can choose to sign in with Switch edu-ID or GitHub', function (string $locale, string $eduIdLabel, string $gitHubLabel) {
    $this->get(route('login'), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee($eduIdLabel)
        ->assertSee(route('eduid.redirect'), false)
        ->assertSee($gitHubLabel)
        ->assertSee(route('github.redirect'), false);
})->with([
    'English' => ['en', 'Sign in with Switch edu-ID', 'Sign in with GitHub'],
    'French' => ['fr', 'Se connecter avec Switch edu-ID', 'Se connecter avec GitHub'],
]);

test('a sign-in error is shown on the page', function () {
    $this->withSession(['error' => 'Sign-in failed. Please try again.'])
        ->get(route('login'), ['Accept-Language' => 'en'])
        ->assertSee('Sign-in failed. Please try again.');
});

test('signed-in users are sent home', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('login'))
        ->assertRedirect(route('home'));
});

test('signing out sends guests away from pages requiring an account', function () {
    $this->post(route('logout'))->assertRedirect(route('login'));
});

test('a browser that lost its session by inactivity is told so', function (string $locale, string $message) {
    $this->withCookie(RememberLastSignIn::COOKIE, 'github')
        ->get(route('login'), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee($message);
})->with([
    'English' => ['en', 'Your session has expired. Sign in again to continue.'],
    'French' => ['fr', 'Votre session a expiré. Reconnectez-vous pour continuer.'],
]);

test('a browser that never signed in, or signed out, is not told its session expired', function (?string $cookie) {
    $this->withCookies(array_filter([RememberLastSignIn::COOKIE => $cookie]))
        ->get(route('login'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertDontSee('Your session has expired.');
})->with([
    'never signed in' => [null],
    'signed out' => ['github:signed_out'],
]);

test('the provider used last is offered first', function (?string $cookie, array $order) {
    $this->withCookies(array_filter([RememberLastSignIn::COOKIE => $cookie]))
        ->get(route('login'), ['Accept-Language' => 'en'])
        ->assertSeeInOrder($order);
})->with([
    'never signed in' => [null, ['Sign in with Switch edu-ID', 'Sign in with GitHub']],
    'GitHub, signed out' => ['github:signed_out', ['Sign in with GitHub', 'Sign in with Switch edu-ID']],
    'GitHub, session expired' => ['github', ['Sign in with GitHub', 'Sign in with Switch edu-ID']],
    'edu-ID' => ['eduid', ['Sign in with Switch edu-ID', 'Sign in with GitHub']],
    'unknown value' => ['something', ['Sign in with Switch edu-ID', 'Sign in with GitHub']],
]);

test('signing in remembers the provider in a cookie, and signing out marks it as signed out', function () {
    $user = User::factory()->withGitHub()->create();

    Auth::login($user);

    expect(Cookie::queued(RememberLastSignIn::COOKIE)->getValue())->toBe('github');

    $this->actingAs($user)
        ->withCookie(RememberLastSignIn::COOKIE, 'github')
        ->post(route('logout'))
        ->assertCookie(RememberLastSignIn::COOKIE, 'github:signed_out');
});
