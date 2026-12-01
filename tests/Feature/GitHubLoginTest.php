<?php

use App\Enums\AuthProvider;
use App\Models\User;
use App\Models\Workspace;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GitHubUser;

beforeEach(function () {
    config([
        'services.github.client_id' => 'beescreens-github-client',
        'services.github.client_secret' => 'secret',
    ]);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function fakeGitHubUser(array $attributes = []): GitHubUser
{
    $gitHubUser = (new GitHubUser)->map([
        'id' => 4242,
        'nickname' => 'ada',
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.ch',
        ...$attributes,
    ]);

    Socialite::shouldReceive('driver->user')->andReturn($gitHubUser);

    return $gitHubUser;
}

test('signing in redirects to GitHub', function () {
    $location = $this->get(route('github.redirect'))->assertRedirect()->headers->get('Location');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    expect($location)->toStartWith('https://github.com/login/oauth/authorize?')
        ->and($query)->toMatchArray([
            'client_id' => 'beescreens-github-client',
            'redirect_uri' => route('github.callback'),
            'response_type' => 'code',
            'scope' => 'user:email',
        ]);
});

test('a first sign-in creates the account and signs the user in', function () {
    fakeGitHubUser();

    $this->get(route('github.callback'))->assertRedirect(route('home'));

    $user = User::sole();

    expect($user->only('provider', 'provider_id', 'name', 'email'))->toBe([
        'provider' => AuthProvider::GitHub,
        'provider_id' => '4242',
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.ch',
    ]);
    $this->assertAuthenticatedAs($user);
});

test('a returning user is updated instead of duplicated', function () {
    $user = User::factory()->withGitHub()->create(['provider_id' => '4242', 'name' => 'Old Name']);
    fakeGitHubUser(['name' => 'New Name', 'email' => 'new@example.ch']);

    $this->get(route('github.callback'));

    expect(User::count())->toBe(1)
        ->and($user->fresh()->only('name', 'email'))->toBe(['name' => 'New Name', 'email' => 'new@example.ch']);
    $this->assertAuthenticatedAs($user);
});

test('users are identified by their GitHub ID, not their email or another provider', function () {
    User::factory()->create(['provider_id' => '4242', 'email' => 'ada@example.ch']);
    fakeGitHubUser();

    $this->get(route('github.callback'));

    expect(User::count())->toBe(2);
    $this->assertAuthenticatedAs(User::firstWhere(['provider' => AuthProvider::GitHub, 'provider_id' => '4242']));
});

test('the username is used when no name is set', function () {
    fakeGitHubUser(['name' => null, 'email' => null]);

    $this->get(route('github.callback'));

    expect(User::sole()->displayName())->toBe('ada');
});

test('the user returns to the page they wanted after signing in', function () {
    fakeGitHubUser();

    $this->withSession(['url.intended' => url('/somewhere')])
        ->get(route('github.callback'))
        ->assertRedirect(url('/somewhere'));
});

test('a cancelled sign-in signs nobody in', function () {
    $this->get(route('github.callback', ['error' => 'access_denied']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', __('ui.common.auth.cancelled'));

    $this->assertGuest();
});

test('a sign-in with an invalid state is refused', function () {
    $this->withSession(['state' => 'expected-state'])
        ->get(route('github.callback', ['state' => 'forged-state', 'code' => 'code']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', __('ui.common.auth.failed'));

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('a failure while contacting GitHub is reported', function () {
    Socialite::shouldReceive('driver->user')->andThrow(
        new ConnectException('Connection refused', new Request('POST', 'https://github.com/login/oauth/access_token')),
    );

    $this->get(route('github.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', __('ui.common.auth.failed'));

    $this->assertGuest();
});

test('signed-in users cannot start another sign-in', function (string $routeName) {
    $this->actingAs(User::factory()->withGitHub()->create())
        ->get(route($routeName))
        ->assertRedirect(route('home'));
})->with(['github.redirect', 'github.callback']);

test('signing in gives the user a personal workspace', function () {
    fakeGitHubUser();

    $this->get(route('github.callback'));

    expect(User::sole()->personalWorkspace?->members()->pluck('users.id')->all())->toBe([User::sole()->id]);
});

test('an existing user without a personal workspace gets one when signing in', function () {
    fakeGitHubUser();
    $user = User::factory()->withGitHub()->create(['provider_id' => '4242']);
    $user->personalWorkspace->delete();

    $this->get(route('github.callback'));

    expect($user->fresh()->personalWorkspace)->not->toBeNull()
        ->and(Workspace::where('personal_user_id', $user->id)->count())->toBe(1);
});
