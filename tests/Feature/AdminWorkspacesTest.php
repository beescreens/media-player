<?php

use App\Enums\WorkspaceRole;
use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

test('only administrators can open the workspaces list', function () {
    $this->get(route('admin.workspaces'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())->get(route('admin.workspaces'))->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.workspaces'))->assertOk();
});

test('the workspaces list has breadcrumbs under the administration', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.workspaces'), ['Accept-Language' => 'fr'])
        ->assertOk()
        ->assertSeeInOrder(['Administration', 'Espaces de travail', 'Espaces de travail']);
});

test('administrators see every workspace, personal ones with their owner', function () {
    $this->actingAs(User::factory()->admin()->create(['name' => 'Admin Person']));
    User::factory()->create(['name' => 'Ada Lovelace']);
    Workspace::factory()->create(['name' => 'Campus Screens']);

    Livewire::test('pages::admin.workspaces')
        ->assertSeeInOrder(['Campus Screens', 'Personal workspace of Ada Lovelace'])
        ->assertSee('Personal workspace of Admin Person');
});

test('the search matches the workspace name or a member', function (string $search) {
    $this->actingAs(User::factory()->admin()->create());
    $ada = User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.ch']);
    Workspace::factory()->withMember($ada)->create(['name' => 'Campus Screens']);
    Workspace::factory()->create(['name' => 'Library Displays']);

    Livewire::test('pages::admin.workspaces')
        ->set('search', $search)
        ->assertSee('Campus Screens')
        ->assertDontSee('Library Displays');
})->with(['name' => 'Campus', 'member name' => 'Lovelace', 'member email' => 'ada@']);

test('administrators can open and manage a workspace they are not a member of', function () {
    $owner = User::factory()->create(['name' => 'Ada Lovelace']);
    $workspace = Workspace::factory()->withOwner($owner)->create(['name' => 'Campus Screens']);
    $member = User::factory()->create();
    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('workspaces.show', $workspace), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('You are viewing this workspace as a site administrator. It is owned by Ada Lovelace.');

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->call('enableInvitationLink')
        ->call('removeMember', $member->id)
        ->assertHasNoErrors();

    Livewire::test('pages::workspaces.settings.general', ['workspace' => $workspace])
        ->assertDontSee('Leave the workspace')
        ->set('name', 'Renamed')
        ->call('rename')
        ->assertHasNoErrors();

    expect($workspace->fresh()->name)->toBe('Renamed')
        ->and($workspace->fresh()->invitation_token)->not->toBeNull()
        ->and($workspace->hasMember($member))->toBeFalse();
});

test('administrators can open someone\'s personal workspace but not rename or delete it', function () {
    $owner = User::factory()->create(['name' => 'Ada Lovelace']);
    $personal = $owner->personalWorkspace;
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('workspaces.show', $personal), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('You are viewing this workspace as a site administrator. It is owned by Ada Lovelace.');

    $this->get(route('workspaces.settings', $personal))->assertForbidden();

    $admin = auth()->user();

    foreach (['update', 'delete'] as $ability) {
        expect($admin->can($ability, $personal))->toBeFalse();
    }
});

test('the administrator notice names every owner, by email when they have no name', function (string $locale, string $notice) {
    $workspace = Workspace::factory()
        ->withOwner(User::factory()->create(['name' => 'Alan Turing']))
        ->withOwner(User::factory()->create(['name' => null, 'email' => 'grace@example.com']))
        ->withMember(User::factory()->create(['name' => 'Mia Member']))
        ->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('workspaces.show', $workspace), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee($notice)
        ->assertDontSee('Mia Member');
})->with([
    'English' => ['en', 'You are viewing this workspace as a site administrator. It is owned by Alan Turing and grace@example.com.'],
    'French' => ['fr', 'Vous consultez cet espace de travail en tant qu\'administrateur du site. Il est géré par Alan Turing et grace@example.com.'],
]);

test('the breadcrumbs of a workspace start from the administration for administrators who are not members', function () {
    $workspace = Workspace::factory()->withOwner(User::factory()->create())->create(['name' => 'Campus Screens']);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test('pages::workspaces.settings.general', ['workspace' => $workspace])
        ->assertSeeHtml('href="'.route('admin.workspaces').'"')
        ->assertDontSeeHtml('href="'.route('workspaces.index').'"')
        ->assertSeeInOrder(['Administration', 'Workspaces', 'Campus Screens', 'Settings', 'Settings of Campus Screens']);

    $workspace->members()->attach(auth()->user(), ['role' => WorkspaceRole::Member]);

    Livewire::test('pages::workspaces.show', ['workspace' => $workspace])
        ->assertSeeHtml('href="'.route('workspaces.index').'"')
        ->assertDontSee('Administration');
});

test('the workspaces list counts the slideshows of each workspace', function () {
    $workspace = Workspace::factory()->create(['name' => 'Campus Screens']);
    Slideshow::factory()->for($workspace)->count(3)->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test('pages::admin.workspaces')
        ->assertSeeInOrder(['Members', 'Slideshows', 'Created', 'Campus Screens', '0', '3']);
});
