<?php

use App\Models\User;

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
