<?php

use App\Models\Slide;
use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake(config('slideshows.disk'));
});

test('the personal alias opens the signed-in user\'s own personal workspace', function () {
    $ada = User::factory()->create(['name' => 'Ada Lovelace']);
    $alan = User::factory()->create(['name' => 'Alan Turing']);

    foreach ([$ada, $alan] as $user) {
        $this->actingAs($user)->get('/workspaces/personal')->assertRedirect(route('slideshows.index'));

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

test('another user\'s personal workspace is forbidden, even with public slideshows', function () {
    $owner = User::factory()->create();
    Slide::factory()->for(Slideshow::factory()->public()->for($owner->personalWorkspace))->create();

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

test('opening one of my workspaces makes it current and shows its slideshows', function () {
    $member = User::factory()->create();
    $workspace = Workspace::factory()->withMember($member)->create(['name' => 'Campus Screens']);
    Slideshow::factory()->for($workspace)->create(['name' => 'Hall screens']);

    $this->actingAs($member)->followingRedirects()->get(route('workspaces.show', $workspace))
        ->assertOk()
        ->assertSeeLivewire('pages::slideshows.index')
        ->assertSee(['Campus Screens', 'Hall screens'])
        ->assertDontSee('You are viewing this workspace as a site administrator.');
});

test('visitors only see the public slideshows of a workspace, without the actions of its members', function (bool $signedIn) {
    $workspace = Workspace::factory()->withOwner(User::factory()->create(['name' => 'Olivia Owner']))->create(['name' => 'Campus Screens']);

    foreach (['Public one' => 'public', 'Link one' => 'link', 'Private one' => 'private'] as $name => $visibility) {
        Slide::factory()->for(Slideshow::factory()->for($workspace)->create(['name' => $name, 'visibility' => $visibility]))->create();
    }

    Slideshow::factory()->public()->for($workspace)->create(['name' => 'Empty public one']);

    if ($signedIn) {
        $this->actingAs(User::factory()->create());
    }

    $this->get(route('workspaces.show', $workspace), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee(['Campus Screens', 'Public one'])
        ->assertSee('href="'.route('slideshows.show', Slideshow::firstWhere('name', 'Public one')).'"', escape: false)
        ->assertDontSee(['Link one', 'Private one', 'Empty public one', '1 member', 'Olivia Owner', 'New slideshow', 'You are viewing this workspace'])
        ->assertDontSee('href="'.route('workspaces.settings', $workspace).'"', escape: false);
})->with(['guest' => [false], 'signed in' => [true]]);

test('the search of visitors does not find the slideshows that are not public', function () {
    $workspace = Workspace::factory()->create();

    foreach (['Public hall' => 'public', 'Public garden' => 'public', 'Private hall' => 'private'] as $name => $visibility) {
        Slide::factory()->for(Slideshow::factory()->for($workspace)->create(['name' => $name, 'visibility' => $visibility]))->create();
    }

    Livewire::withQueryParams(['search' => 'hall'])
        ->test('pages::workspaces.show', ['workspace' => $workspace])
        ->assertSee('Public hall')
        ->assertDontSee(['Public garden', 'Private hall']);
});

test('a workspace without public slideshows is closed to visitors, and guests sign in then come back', function () {
    $workspace = Workspace::factory()->create(['name' => 'Campus Screens']);
    Slide::factory()->for(Slideshow::factory()->link()->for($workspace))->create();

    $this->get(route('workspaces.show', $workspace))->assertRedirect(route('login'))->assertDontSee('Campus Screens');
    expect(session('url.intended'))->toBe(route('workspaces.show', $workspace));

    $this->actingAs(User::factory()->create())->get(route('workspaces.show', $workspace))->assertForbidden();
});
