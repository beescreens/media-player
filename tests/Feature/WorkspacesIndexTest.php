<?php

use App\Enums\WorkspaceRole;
use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

test('the page lists only my workspaces with my role and their member count', function () {
    $user = User::factory()->create();
    $shared = Workspace::factory()->withMember($user)->create(['name' => 'Campus Screens']);
    $shared->members()->attach(User::factory()->create(), ['role' => WorkspaceRole::Owner]);
    Workspace::factory()->create(['name' => 'Hidden Screens']);

    $this->actingAs($user)->get(route('workspaces.index'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSeeInOrder(['Personal workspace', 'Campus Screens', 'Member', '2 members'])
        ->assertDontSee('Hidden Screens');
});

test('the personal workspace card says it is only for me instead of my role and its member count', function (string $locale, string $hint) {
    $user = User::factory()->create();

    app()->setLocale($locale);

    $this->actingAs($user);

    Livewire::test('pages::workspaces.index')
        ->assertSeeInOrder([__('ui.workspaces.personal'), $hint])
        ->assertDontSee(__('ui.workspaces.roles.owner'))
        ->assertDontSee(trans_choice('ui.workspaces.members_count', 1));
})->with([
    'English' => ['en', 'Only for you'],
    'French' => ['fr', 'Réservé à vous'],
]);

test('creating a workspace makes me its owner and opens it', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test('create-workspace')
        ->set('name', 'BeeScreens Lab')
        ->call('create')
        ->assertHasNoErrors();

    $workspace = Workspace::firstWhere('name', 'BeeScreens Lab');

    $component->assertRedirect(route('slideshows.index'));
    expect($user->fresh()->currentWorkspace()->is($workspace))->toBeTrue();
    expect($workspace->isPersonal())->toBeFalse()
        ->and($workspace->roleOf($user))->toBe(WorkspaceRole::Owner)
        ->and($workspace->members()->count())->toBe(1);
});

test('a workspace needs a name of at most 255 characters', function (string $name) {
    $this->actingAs(User::factory()->create());

    Livewire::test('create-workspace')
        ->set('name', $name)
        ->call('create')
        ->assertHasErrors(['name']);

    expect(Workspace::whereNull('personal_user_id')->exists())->toBeFalse();
})->with([
    'empty' => [''],
    'only spaces' => ['   '],
    'too long' => [str_repeat('a', 256)],
]);

test('the search filters my workspaces by name', function () {
    $user = User::factory()->create();
    Workspace::factory()->withMember($user)->create(['name' => 'Campus Screens']);
    Workspace::factory()->withMember($user)->create(['name' => 'Library Displays']);
    Workspace::factory()->create(['name' => 'Campus Hidden']);
    $this->actingAs($user);

    Livewire::test('pages::workspaces.index')
        ->set('search', 'campus')
        ->assertSee('Campus Screens')
        ->assertDontSee(['Library Displays', 'Campus Hidden', 'Personal workspace']);
});

test('the search finds the personal workspace by its translated name', function (string $locale, string $search) {
    app()->setLocale($locale);
    $user = User::factory()->create();
    Workspace::factory()->withMember($user)->create(['name' => 'Campus Screens']);
    $this->actingAs($user);

    Livewire::test('pages::workspaces.index')
        ->set('search', $search)
        ->assertSee(__('ui.workspaces.personal'))
        ->assertDontSee('Campus Screens');
})->with([
    'English' => ['en', 'personal'],
    'French' => ['fr', 'personnel'],
]);

test('a search without results says so', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::workspaces.index')
        ->set('search', 'nothing matches this')
        ->assertSee('No workspaces found.');
});

test('the search is kept in the URL', function () {
    $user = User::factory()->create();
    Workspace::factory()->withMember($user)->create(['name' => 'Campus Screens']);
    Workspace::factory()->withMember($user)->create(['name' => 'Library Displays']);

    $this->actingAs($user);

    Livewire::withQueryParams(['search' => 'Library'])
        ->test('pages::workspaces.index')
        ->assertSet('search', 'Library')
        ->assertSee('Library Displays')
        ->assertDontSee('Campus Screens');
});

test('the page header opens the creation form in a modal', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::workspaces.index')
        ->assertSeeHtmlInOrder(["name: 'create-workspace'", 'Create a workspace'])
        ->assertSeeLivewire('create-workspace');

    Livewire::test('create-workspace')
        ->assertSeeHtml('data-modal="create-workspace"')
        ->assertSeeInOrder(['Create a workspace', 'Name', 'Cancel', 'Create']);
});

test('each workspace card is covered by the link to the workspace', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->withMember($user)->create(['name' => 'Campus Screens']);
    $this->actingAs($user);

    Livewire::test('pages::workspaces.index')
        ->assertSeeHtmlInOrder([
            'relative flex flex-col gap-2',
            'after:absolute after:inset-0',
            'href="'.route('workspaces.show', $workspace).'"',
            'Campus Screens',
            '</a>',
            'data-flux-icon',
        ]);
});

test('creating a workspace with the name of one of mine warns but is allowed', function () {
    $user = User::factory()->create();
    Workspace::factory()->withMember($user)->create(['name' => 'Campus Screens']);
    $this->actingAs($user);

    Livewire::test('create-workspace')
        ->set('name', 'Library')
        ->assertDontSee('You are already a member of a workspace named')
        ->set('name', '  campus   SCREENS ')
        ->assertSee('You are already a member of a workspace named campus SCREENS.')
        ->call('create')
        ->assertHasNoErrors();

    expect($user->workspaces()->where('name', 'campus SCREENS')->exists())->toBeTrue();
});

test('the names of other people\'s workspaces do not trigger the warning', function () {
    Workspace::factory()->create(['name' => 'Campus Screens']);
    $this->actingAs(User::factory()->create());

    Livewire::test('create-workspace')
        ->set('name', 'Campus Screens')
        ->assertDontSee('You are already a member of a workspace named');
});

test('each workspace card shows how many slideshows the workspace has', function () {
    $user = User::factory()->create();
    $shared = Workspace::factory()->withMember($user)->create(['name' => 'Campus Screens']);
    Slideshow::factory()->for($shared)->count(2)->create();
    Slideshow::factory()->for($user->personalWorkspace)->create();
    $this->actingAs($user);

    Livewire::test('pages::workspaces.index')
        ->assertSeeInOrder(['Personal workspace', 'Only for you', '1 slideshow', 'Campus Screens', '1 member', '2 slideshows']);
});
