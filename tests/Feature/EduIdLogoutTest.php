<?php

use App\Models\User;

beforeEach(function () {
    config(['services.eduid.client_id' => 'beescreens-client']);
});

test('signing out ends the app session and then the Switch edu-ID session', function (bool $usesTestIdp, string $host) {
    config(['services.eduid.use_test_idp' => $usesTestIdp]);

    $location = $this->actingAs(User::factory()->create())
        ->withSession(['eduid_id_token' => 'id-token-value'])
        ->post(route('logout'))
        ->assertRedirect()
        ->headers->get('Location');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    expect($location)->toStartWith("https://{$host}/idp/profile/oidc/end-session?")
        ->and($query)->toBe([
            'id_token_hint' => 'id-token-value',
            'client_id' => 'beescreens-client',
            'post_logout_redirect_uri' => route('home'),
        ]);
    $this->assertGuest();
    expect(session('eduid_id_token'))->toBeNull();
})->with([
    'production' => [false, 'login.eduid.ch'],
    'test' => [true, 'login.test.eduid.ch'],
]);

test('signing out a GitHub user ends the app session and returns home', function () {
    $this->actingAs(User::factory()->withGitHub()->create())
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

test('signing out requires a POST request', function () {
    $this->actingAs(User::factory()->create())
        ->get('/logout')
        ->assertMethodNotAllowed();

    $this->assertAuthenticated();
});

test('guests cannot sign out', function () {
    $this->post(route('logout'))->assertRedirect(route('login'));
});
