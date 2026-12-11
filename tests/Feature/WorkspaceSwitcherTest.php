<?php

use App\Models\Slide;
use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('slideshows.disk'));

    $this->user = User::factory()->create();
    $this->workspace = Workspace::factory()->withMember($this->user)->create(['name' => 'Campus Screens']);
    $this->actingAs($this->user);
});

test('the personal workspace is the current one until another is opened', function () {
    $this->get(route('home'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('aria-label="Account menu, current workspace: Personal workspace"', escape: false);

    $this->get(route('workspaces.show', $this->workspace))->assertRedirect(route('slideshows.index'));

    $this->get(route('home'), ['Accept-Language' => 'en'])
        ->assertSee('aria-label="Account menu, current workspace: Campus Screens"', escape: false);

    expect($this->user->fresh()->currentWorkspace()->is($this->workspace))->toBeTrue();
});

test('opening a slideshow of one of my workspaces makes that workspace current', function (string $route) {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    $this->get(route($route, $slideshow), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('aria-label="Account menu, current workspace: Campus Screens"', escape: false);

    expect($this->user->fresh()->currentWorkspace()->is($this->workspace))->toBeTrue();
})->with(['slideshows.show', 'slideshows.edit', 'slideshows.edit.media', 'slideshows.edit.order']);

test('playing a slideshow does not change the current workspace', function () {
    $this->get(route('slideshows.play', Slideshow::factory()->for($this->workspace)->create()))->assertOk();

    expect($this->user->fresh()->currentWorkspace()->isPersonal())->toBeTrue();
});

test('a workspace I no longer have access to is replaced by my personal one', function (Closure $loseAccess) {
    $this->user->switchToWorkspace($this->workspace);

    $loseAccess($this->workspace, $this->user);

    $this->actingAs($this->user->fresh())->get(route('home'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('aria-label="Account menu, current workspace: Personal workspace"', escape: false)
        ->assertDontSee('Campus Screens');
})->with([
    'left or removed' => [fn (Workspace $workspace, User $user) => $workspace->members()->detach($user)],
    'deleted' => [fn (Workspace $workspace, User $user) => $workspace->delete()],
]);

test('administrators visiting a workspace they are not a member of keep their current one', function () {
    $administrator = User::factory()->admin()->create();

    $this->actingAs($administrator)->get(route('workspaces.show', $this->workspace))->assertOk();

    expect($administrator->fresh()->currentWorkspace()->is($administrator->personalWorkspace))->toBeTrue();
});

test('viewing a public slideshow of another workspace keeps my current one', function () {
    $slideshow = Slideshow::factory()->public()->create();
    Slide::factory()->for($slideshow)->create();

    $this->get(route('slideshows.show', $slideshow))->assertOk();

    expect($this->user->fresh()->currentWorkspace()->isPersonal())->toBeTrue();
});

test('the account menu lists my workspaces, personal one first, then managing them', function () {
    Workspace::factory()->withMember($this->user)->create(['name' => 'Art Gallery']);
    Workspace::factory()->create(['name' => 'Hidden Screens']);

    $this->get(route('home'), ['Accept-Language' => 'en'])
        ->assertSeeInOrder([
            'href="'.route('workspaces.show', $this->user->personalWorkspace).'"',
            'Art Gallery',
            'href="'.route('workspaces.show', $this->workspace).'"',
            'href="'.route('workspaces.index').'"',
            'Manage workspaces',
            'Sign out',
        ], escape: false)
        ->assertDontSee(['Create a workspace', 'Hidden Screens']);
});

test('guests have no account menu', function () {
    $this->app['auth']->logout();

    $this->get(route('home'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertDontSee(['Account menu', 'Manage workspaces']);
});
