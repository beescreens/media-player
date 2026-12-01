<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('a role can be set by user ID or email', function (Closure $identifier) {
    $user = User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.ch']);

    $this->artisan('user:set-role', ['user' => $identifier($user), 'role' => 'manager'])
        ->expectsOutputToContain('[Ada Lovelace] now has the role [manager].')
        ->assertSuccessful();

    expect($user->fresh()->role)->toBe(Role::Manager);
})->with([
    'ID' => fn (User $user): string => (string) $user->id,
    'email' => fn (User $user): string => $user->email,
]);

test('setting a role replaces the current one', function () {
    $user = User::factory()->withRole(Role::Administrator)->create();

    $this->artisan('user:set-role', ['user' => $user->id, 'role' => 'manager'])->assertSuccessful();

    expect($user->fresh()->role)->toBe(Role::Manager);
});

test('the role can be removed', function () {
    $user = User::factory()->withRole(Role::Manager)->create(['name' => 'Ada Lovelace']);

    $this->artisan('user:remove-role', ['user' => $user->id])
        ->expectsOutputToContain('[Ada Lovelace] no longer has a role.')
        ->assertSuccessful();

    expect($user->fresh()->role)->toBeNull();
});

test('the role is asked for when it is not given', function () {
    $user = User::factory()->create();

    $this->artisan('user:set-role', ['user' => $user->id])
        ->expectsChoice('Which role?', 'administrator', ['manager', 'administrator'])
        ->assertSuccessful();

    expect($user->fresh()->role)->toBe(Role::Administrator);
});

test('the commands fail for an unknown user or role', function (string $command, array $arguments, string $message) {
    User::factory()->create(['email' => 'ada@example.ch']);

    $this->artisan($command, $arguments)
        ->expectsOutputToContain($message)
        ->assertFailed();

    expect(User::sole()->role)->toBeNull();
})->with([
    'unknown user ID' => ['user:set-role', ['user' => '999', 'role' => 'manager'], 'No user found for [999]'],
    'unknown email' => ['user:set-role', ['user' => 'nobody@example.ch', 'role' => 'manager'], 'No user found for [nobody@example.ch]'],
    'unknown role' => ['user:set-role', ['user' => 'ada@example.ch', 'role' => 'moderator'], 'Unknown role [moderator]. Valid roles: manager, administrator.'],
    'removing from an unknown user' => ['user:remove-role', ['user' => '999'], 'No user found for [999]'],
]);

test('an email shared by several users must be replaced by an ID', function () {
    User::factory()->count(2)->create(['email' => 'shared@example.ch']);

    $this->artisan('user:set-role', ['user' => 'shared@example.ch', 'role' => 'manager'])
        ->expectsOutputToContain('Several users have the email [shared@example.ch]')
        ->assertFailed();
});

test('the users are listed with their provider and role', function () {
    $manager = User::factory()->withRole(Role::Manager)->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.ch']);
    $member = User::factory()->withGitHub()->create(['name' => 'Alan Turing', 'email' => 'alan@example.ch']);

    $this->artisan('user:list')
        ->expectsTable(['ID', 'Provider', 'Name', 'Email', 'Role'], [
            [$manager->id, 'Switch edu-ID', 'Ada Lovelace', 'ada@example.ch', 'manager'],
            [$member->id, 'GitHub', 'Alan Turing', 'alan@example.ch', ''],
        ])
        ->assertSuccessful();
});

test('listing without users explains when they appear', function () {
    $this->artisan('user:list')
        ->expectsOutputToContain('Users are created when they first sign in.')
        ->assertSuccessful();
});

test('a role includes the rights of the lower roles', function (?Role $role, bool $isManager, bool $isAdministrator) {
    $user = User::factory()->state(['role' => $role])->create();

    expect($user->hasRole(Role::Manager))->toBe($isManager)
        ->and($user->hasRole(Role::Administrator))->toBe($isAdministrator);
})->with([
    'administrator' => [Role::Administrator, true, true],
    'manager' => [Role::Manager, true, false],
    'no role' => [null, false, false],
]);

test('signing in never changes the role', function () {
    $user = User::factory()->withRole(Role::Administrator)->create();

    $user->update(['role' => null, 'name' => 'New Name']);

    expect($user->fresh()->role)->toBe(Role::Administrator);
});

test('the database accepts every role and nothing else', function () {
    foreach (Role::cases() as $role) {
        DB::table('users')->insert(['provider' => 'eduid', 'provider_id' => $role->value, 'role' => $role->value]);
    }

    expect(fn () => DB::table('users')->insert(['provider' => 'eduid', 'provider_id' => 'other', 'role' => 'owner']))
        ->toThrow(QueryException::class);
});
