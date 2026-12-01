<?php

use App\Enums\Role;
use App\Models\User;
use Livewire\Livewire;

function administrator(): User
{
    return User::factory()->withRole(Role::Administrator)->create(['name' => 'Admin Person']);
}

test('guests are sent to sign in', function () {
    $this->get(route('admin.users'))->assertRedirect(route('login'));
});

test('only administrators can open the page', function (?Role $role) {
    $this->actingAs(User::factory()->state(['role' => $role])->create())
        ->get(route('admin.users'))
        ->assertForbidden();
})->with([
    'no role' => [null],
    'manager' => [Role::Manager],
]);

test('administrators see the page in their language', function (string $locale, string $title) {
    $this->actingAs(administrator())
        ->get(route('admin.users'), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee('<title>'.e($title.' - '.config('app.name')).'</title>', false)
        ->assertSeeLivewire('pages::admin.users');
})->with([
    'English' => ['en', 'Users'],
    'French' => ['fr', 'Utilisateurs'],
]);

test('administrators see the users with their role', function () {
    $this->actingAs(administrator());
    User::factory()->withRole(Role::Manager)->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.ch']);
    User::factory()->create(['name' => 'Alan Turing', 'email' => 'alan@example.ch']);

    Livewire::test('pages::admin.users')
        ->assertSeeInOrder(['Ada Lovelace', 'ada@example.ch', 'Alan Turing', 'alan@example.ch'])
        ->assertSeeHtmlInOrder([
            'Ada Lovelace', 'selected="selected"', 'value="manager"',
            'Alan Turing', 'selected="selected"', 'value=""',
        ]);
});

test('the search filters users by name or email', function (string $search) {
    $this->actingAs(administrator());
    User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.ch']);
    User::factory()->create(['name' => 'Alan Turing', 'email' => 'alan@example.ch']);

    Livewire::test('pages::admin.users')
        ->set('search', $search)
        ->assertSee('Ada Lovelace')
        ->assertDontSee('Alan Turing');
})->with(['name' => 'Lovelace', 'email' => 'ada@']);

test('a search without results says so', function () {
    $this->actingAs(administrator());

    Livewire::test('pages::admin.users')
        ->set('search', 'nobody')
        ->assertSee('No users found.');
});

test('users are paginated', function () {
    $this->actingAs(administrator());
    User::factory()->count(25)->sequence(fn ($sequence) => ['name' => sprintf('User %02d', $sequence->index)])->create();

    Livewire::test('pages::admin.users')
        ->assertSee('Admin Person')
        ->assertSee('User 23')
        ->assertDontSee('User 24')
        ->call('nextPage')
        ->assertSee('User 24')
        ->assertDontSee('Admin Person');
});

test('administrators can set and remove a role', function (string $role, ?Role $expectedRole) {
    $this->actingAs(administrator());
    $user = User::factory()->withRole(Role::Manager)->create(['name' => 'Ada Lovelace']);

    Livewire::test('pages::admin.users')
        ->call('updateRole', $user->id, $role)
        ->assertHasNoErrors();

    expect($user->fresh()->role)->toBe($expectedRole);
})->with([
    'administrator' => ['administrator', Role::Administrator],
    'no role' => ['', null],
]);

test('an unknown role is rejected', function () {
    $this->actingAs(administrator());
    $user = User::factory()->withRole(Role::Manager)->create();

    Livewire::test('pages::admin.users')
        ->call('updateRole', $user->id, 'owner')
        ->assertHasErrors(['role']);

    expect($user->fresh()->role)->toBe(Role::Manager);
});

test('administrators cannot change their own role', function () {
    $administrator = administrator();
    $this->actingAs($administrator);

    Livewire::test('pages::admin.users')
        ->assertSee('You cannot change your own role.')
        ->call('updateRole', $administrator->id, '')
        ->assertForbidden();

    expect($administrator->fresh()->role)->toBe(Role::Administrator);
});

test('managers cannot change roles even by calling the action', function () {
    $this->actingAs(User::factory()->withRole(Role::Manager)->create());
    $user = User::factory()->create();

    Livewire::test('pages::admin.users')
        ->call('updateRole', $user->id, 'administrator')
        ->assertForbidden();

    expect($user->fresh()->role)->toBeNull();
});
