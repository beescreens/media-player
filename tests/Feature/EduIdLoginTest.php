<?php

use App\Enums\AuthProvider;
use App\Models\User;
use App\Models\Workspace;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Laravel\Socialite\Facades\Socialite;
use SocialiteProviders\Manager\OAuth2\User as EduIdUser;

beforeEach(function () {
    config([
        'services.eduid.client_id' => 'beescreens-client',
        'services.eduid.client_secret' => 'secret',
        'services.eduid.use_test_idp' => false,
    ]);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function fakeEduIdUser(array $attributes = []): EduIdUser
{
    $eduIdUser = (new EduIdUser)->map([
        'id' => 'pairwise-subject-123',
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.ch',
        'id_token' => 'id-token-value',
        ...$attributes,
    ]);

    Socialite::shouldReceive('driver->enablePKCE->user')->andReturn($eduIdUser);

    return $eduIdUser;
}

/**
 * @return array<string, string>
 */
function authorizationQuery(string $url): array
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    return $query;
}

test('signing in redirects to Switch edu-ID with the userinfo scope and PKCE', function (bool $usesTestIdp, string $host) {
    config(['services.eduid.use_test_idp' => $usesTestIdp]);

    $location = $this->get(route('eduid.redirect'))->assertRedirect()->headers->get('Location');

    expect($location)->toStartWith("https://{$host}/idp/profile/oidc/authorize?")
        ->and(authorizationQuery($location))->toMatchArray([
            'client_id' => 'beescreens-client',
            'redirect_uri' => route('eduid.callback'),
            'response_type' => 'code',
            'code_challenge_method' => 'S256',
        ])
        ->and(explode(' ', authorizationQuery($location)['scope']))->toContain('openid', 'https://eduid.ch/scope/userinfo.read');
})->with([
    'production' => [false, 'login.eduid.ch'],
    'test' => [true, 'login.test.eduid.ch'],
]);

test('a first sign-in creates the account and signs the user in', function () {
    fakeEduIdUser();

    $this->get(route('eduid.callback'))->assertRedirect(route('home'));

    $user = User::sole();

    expect($user->only('provider', 'provider_id', 'name', 'email'))->toBe([
        'provider' => AuthProvider::EduId,
        'provider_id' => 'pairwise-subject-123',
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.ch',
    ]);
    $this->assertAuthenticatedAs($user);
    expect(session('eduid_id_token'))->toBe('id-token-value');
});

test('a returning user is updated instead of duplicated', function () {
    $user = User::factory()->create(['provider_id' => 'pairwise-subject-123', 'name' => 'Old Name']);
    fakeEduIdUser(['name' => 'New Name', 'email' => 'new@example.ch']);

    $this->get(route('eduid.callback'));

    expect(User::count())->toBe(1)
        ->and($user->fresh()->only('name', 'email'))->toBe(['name' => 'New Name', 'email' => 'new@example.ch']);
    $this->assertAuthenticatedAs($user);
});

test('users are identified by their edu-ID subject, not their email', function () {
    User::factory()->create(['provider_id' => 'someone-else', 'email' => 'ada@example.ch']);
    User::factory()->withGitHub()->create(['provider_id' => 'pairwise-subject-123']);
    fakeEduIdUser();

    $this->get(route('eduid.callback'));

    expect(User::count())->toBe(3);
    $this->assertAuthenticatedAs(User::firstWhere(['provider' => AuthProvider::EduId, 'provider_id' => 'pairwise-subject-123']));
});

test('the name is built from the given name and surname when no full name is released', function (array $claims, ?string $expectedName) {
    fakeEduIdUser(['name' => null, ...$claims]);

    $this->get(route('eduid.callback'));

    expect(User::sole()->name)->toBe($expectedName);
})->with([
    'both' => [['first_name' => 'Ada', 'last_name' => 'Lovelace'], 'Ada Lovelace'],
    'given name only' => [['first_name' => 'Ada', 'last_name' => null], 'Ada'],
    'neither' => [['first_name' => null, 'last_name' => null], null],
]);

test('a user without a released name or email can still sign in', function () {
    fakeEduIdUser(['name' => null, 'email' => null]);

    $this->get(route('eduid.callback'));

    $this->assertAuthenticatedAs(User::sole());
    expect(User::sole()->displayName())->toBe('pairwise-subject-123');
});

test('the user returns to the page they wanted after signing in', function () {
    fakeEduIdUser();

    $this->withSession(['url.intended' => url('/somewhere')])
        ->get(route('eduid.callback'))
        ->assertRedirect(url('/somewhere'));
});

test('a cancelled sign-in signs nobody in', function () {
    $this->get(route('eduid.callback', ['error' => 'access_denied']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', __('ui.common.auth.cancelled'));

    $this->assertGuest();
});

test('a sign-in with an invalid state is refused', function () {
    $this->withSession(['state' => 'expected-state'])
        ->get(route('eduid.callback', ['state' => 'forged-state', 'code' => 'code']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', __('ui.common.auth.failed'));

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('a failure while contacting Switch edu-ID is reported', function () {
    Socialite::shouldReceive('driver->enablePKCE->user')->andThrow(
        new ConnectException('Connection refused', new Request('POST', 'https://login.eduid.ch/idp/profile/oidc/token')),
    );

    $this->get(route('eduid.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', __('ui.common.auth.failed'));

    $this->assertGuest();
});

test('signed-in users cannot start another sign-in', function (string $routeName) {
    $this->actingAs(User::factory()->create())
        ->get(route($routeName))
        ->assertRedirect(route('home'));
})->with(['eduid.redirect', 'eduid.callback']);

test('signing in gives the user a personal workspace', function () {
    fakeEduIdUser();

    $this->get(route('eduid.callback'));

    expect(User::sole()->personalWorkspace?->members()->pluck('users.id')->all())->toBe([User::sole()->id]);
});

test('an existing user without a personal workspace gets one when signing in', function () {
    fakeEduIdUser();
    $user = User::factory()->create(['provider_id' => 'pairwise-subject-123']);
    $user->personalWorkspace->delete();

    $this->get(route('eduid.callback'));

    expect($user->fresh()->personalWorkspace)->not->toBeNull()
        ->and(Workspace::where('personal_user_id', $user->id)->count())->toBe(1);
});
