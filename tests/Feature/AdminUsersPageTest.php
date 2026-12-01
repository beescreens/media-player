<?php

use App\Models\User;
use Livewire\Livewire;

function administrator(): User
{
    return User::factory()->admin()->create(['name' => 'Admin Person']);
}

test('guests are sent to sign in', function () {
    $this->get(route('admin.users'))->assertRedirect(route('login'));
});

test('only administrators can open the page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.users'))
        ->assertForbidden();
});

test('administrators see the page in their language', function (string $locale, string $title) {
    $this->actingAs(administrator())
        ->get(route('admin.users'), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee('<title>'.e($title.' - '.config('app.name')).'</title>', false)
        ->assertSeeInOrder(['Administration', $title, $title])
        ->assertSeeLivewire('pages::admin.users');
})->with([
    'English' => ['en', 'Users'],
    'French' => ['fr', 'Utilisateurs'],
]);

test('administrators see the users with their provider and administrator status', function () {
    $this->actingAs(administrator());
    User::factory()->admin()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.ch']);
    User::factory()->withGitHub()->create(['name' => 'Alan Turing', 'email' => 'alan@example.ch']);

    Livewire::test('pages::admin.users')
        ->assertSeeInOrder(['Ada Lovelace', 'ada@example.ch', 'Switch edu-ID', 'Alan Turing', 'alan@example.ch', 'GitHub'])
        ->assertSeeHtmlInOrder([
            'Ada Lovelace', 'updateAdmin('.User::firstWhere('name', 'Ada Lovelace')->id.', false)',
            'Alan Turing', 'updateAdmin('.User::firstWhere('name', 'Alan Turing')->id.', true)',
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

test('administrators can grant and remove the administrator rights', function (bool $wasAdmin, bool $isAdmin) {
    $this->actingAs(administrator());
    $user = User::factory()->state(['is_admin' => $wasAdmin])->create(['name' => 'Ada Lovelace']);

    Livewire::test('pages::admin.users')
        ->call('updateAdmin', $user->id, $isAdmin)
        ->assertHasNoErrors()
        ->assertSeeHtml('updateAdmin('.$user->id.', '.($isAdmin ? 'false' : 'true').')');

    expect($user->fresh()->is_admin)->toBe($isAdmin);
})->with([
    'grant' => [false, true],
    'remove' => [true, false],
]);

test('administrators cannot change their own status', function () {
    $administrator = administrator();
    $this->actingAs($administrator);

    Livewire::test('pages::admin.users')
        ->assertSee('You cannot change your own administrator status.')
        ->call('updateAdmin', $administrator->id, false)
        ->assertForbidden();

    expect($administrator->fresh()->is_admin)->toBeTrue();
});

test('other users cannot grant administrator rights even by calling the action', function () {
    $this->actingAs(User::factory()->create());
    $user = User::factory()->create();

    Livewire::test('pages::admin.users')
        ->call('updateAdmin', $user->id, true)
        ->assertForbidden();

    expect($user->fresh()->is_admin)->toBeFalse();
});
