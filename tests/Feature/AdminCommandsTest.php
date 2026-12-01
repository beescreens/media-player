<?php

use App\Models\User;

test('a user can be made an administrator by ID or email', function (Closure $identifier) {
    $user = User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.ch']);

    $this->artisan('user:grant-admin', ['user' => $identifier($user)])
        ->expectsOutputToContain('[Ada Lovelace] is now an administrator.')
        ->assertSuccessful();

    expect($user->fresh()->is_admin)->toBeTrue();
})->with([
    'ID' => fn (User $user): string => (string) $user->id,
    'email' => fn (User $user): string => $user->email,
]);

test('the administrator rights can be removed', function () {
    $user = User::factory()->admin()->create(['name' => 'Ada Lovelace']);

    $this->artisan('user:revoke-admin', ['user' => $user->id])
        ->expectsOutputToContain('[Ada Lovelace] is no longer an administrator.')
        ->assertSuccessful();

    expect($user->fresh()->is_admin)->toBeFalse();
});

test('the commands fail for an unknown user', function (string $command, string $identifier) {
    User::factory()->admin()->create(['email' => 'ada@example.ch']);

    $this->artisan($command, ['user' => $identifier])
        ->expectsOutputToContain("No user found for [{$identifier}]")
        ->assertFailed();

    expect(User::sole()->is_admin)->toBeTrue();
})->with([
    'granting to an unknown ID' => ['user:grant-admin', '999'],
    'granting to an unknown email' => ['user:grant-admin', 'nobody@example.ch'],
    'revoking from an unknown ID' => ['user:revoke-admin', '999'],
]);

test('an email shared by several users must be replaced by an ID', function () {
    User::factory()->count(2)->create(['email' => 'shared@example.ch']);

    $this->artisan('user:grant-admin', ['user' => 'shared@example.ch'])
        ->expectsOutputToContain('Several users have the email [shared@example.ch]')
        ->assertFailed();

    expect(User::where('is_admin', true)->exists())->toBeFalse();
});

test('the users are listed with their provider and administrator status', function () {
    $administrator = User::factory()->admin()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.ch']);
    $member = User::factory()->withGitHub()->create(['name' => 'Alan Turing', 'email' => 'alan@example.ch']);

    $this->artisan('user:list')
        ->expectsTable(['ID', 'Provider', 'Name', 'Email', 'Admin'], [
            [$administrator->id, 'Switch edu-ID', 'Ada Lovelace', 'ada@example.ch', 'Yes'],
            [$member->id, 'GitHub', 'Alan Turing', 'alan@example.ch', ''],
        ])
        ->assertSuccessful();
});

test('listing without users explains when they appear', function () {
    $this->artisan('user:list')
        ->expectsOutputToContain('Users are created when they first sign in.')
        ->assertSuccessful();
});

test('new users are not administrators', function () {
    $user = User::create(['provider' => 'eduid', 'provider_id' => 'subject', 'name' => 'Ada Lovelace']);

    expect($user->is_admin)->toBeFalse()
        ->and($user->fresh()->is_admin)->toBeFalse();
});

test('signing in never changes the administrator status', function () {
    $user = User::factory()->admin()->create();

    $user->update(['is_admin' => false, 'name' => 'New Name']);

    expect($user->fresh()->is_admin)->toBeTrue();
});
