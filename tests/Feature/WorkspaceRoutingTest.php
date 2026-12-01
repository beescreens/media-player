<?php

use App\Models\User;
use App\Models\Workspace;

test('the personal alias opens the signed-in user\'s own personal workspace', function () {
    $ada = User::factory()->create(['name' => 'Ada Lovelace']);
    $alan = User::factory()->create(['name' => 'Alan Turing']);

    foreach ([$ada, $alan] as $user) {
        $this->actingAs($user)->get('/workspaces/personal')
            ->assertOk()
            ->assertSeeLivewire('pages::workspaces.show');

        expect((new Workspace)->resolveRouteBinding('personal')->is($user->personalWorkspace))->toBeTrue();
    }
});

test('links to your own personal workspace use the alias, other workspaces their UUID', function () {
    $user = User::factory()->create();
    $shared = Workspace::factory()->withOwner($user)->create();
    $someoneElse = User::factory()->create();

    $this->actingAs($user);

    expect(route('workspaces.show', $user->personalWorkspace))->toBe(url('/workspaces/personal'))
        ->and(route('workspaces.show', $shared))->toBe(url("/workspaces/{$shared->id}"))
        ->and(route('workspaces.show', $someoneElse->personalWorkspace))->toBe(url("/workspaces/{$someoneElse->personalWorkspace->id}"));
});

test('another user\'s personal workspace is forbidden', function () {
    $owner = User::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get("/workspaces/{$owner->personalWorkspace->id}")
        ->assertForbidden();
});

test('a malformed or unknown workspace ID is not found', function (string $id) {
    $this->actingAs(User::factory()->create())
        ->get("/workspaces/{$id}")
        ->assertNotFound();
})->with([
    'malformed' => ['not-a-uuid'],
    'unknown' => ['01938f2a-0000-7000-8000-000000000000'],
]);

test('guests are sent to sign in', function () {
    $this->get('/workspaces/personal')->assertRedirect(route('login'));
});

test('members can open a shared workspace and non-members cannot', function () {
    $member = User::factory()->create();
    $workspace = Workspace::factory()->withMember($member)->create(['name' => 'Campus Screens']);

    $this->actingAs($member)->get(route('workspaces.show', $workspace))
        ->assertOk()
        ->assertSee('Campus Screens')
        ->assertDontSee('You are viewing this workspace as a site administrator.');

    $this->actingAs(User::factory()->create())->get(route('workspaces.show', $workspace))->assertForbidden();
});

test('the switcher lists only the signed-in user\'s workspaces, personal first', function () {
    $user = User::factory()->create();
    Workspace::factory()->withMember($user)->create(['name' => 'Zebra Screens']);
    Workspace::factory()->withOwner($user)->create(['name' => 'Alpha Screens']);
    Workspace::factory()->create(['name' => 'Hidden Screens']);

    $this->actingAs($user)->get(route('home'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSeeInOrder(['Personal workspace', 'Alpha Screens', 'Zebra Screens', 'All workspaces'])
        ->assertDontSee('Hidden Screens');
});
