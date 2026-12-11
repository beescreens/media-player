<?php

use App\Models\Slide;
use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake(config('slideshows.disk'));

    $this->member = User::factory()->create();
    $this->workspace = Workspace::factory()->withMember($this->member)->create(['name' => 'Campus Screens']);
    $this->member->switchToWorkspace($this->workspace);
});

test('every member and site administrators edit the workspace slideshows, others cannot', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    foreach ([$this->member, User::factory()->admin()->create()] as $user) {
        $this->actingAs($user);

        foreach (['slideshows.show', 'slideshows.edit', 'slideshows.edit.media', 'slideshows.edit.order'] as $route) {
            $this->get(route($route, $slideshow))->assertOk();
        }
    }

    $this->actingAs(User::factory()->create());

    foreach (['slideshows.edit', 'slideshows.edit.media', 'slideshows.edit.order'] as $route) {
        $this->get(route($route, $slideshow))->assertForbidden();
    }

    $this->app['auth']->logout();

    $this->get(route('slideshows.edit', $slideshow))->assertRedirect(route('login'));
});

test('slideshows have random UUIDv4 IDs used in their URLs, and malformed IDs are not found', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    expect(Str::isUuid($slideshow->id, 4))->toBeTrue()
        ->and(route('slideshows.show', $slideshow))->toEndWith("/slideshows/{$slideshow->id}")
        ->and(route('slideshows.play', $slideshow))->toEndWith("/slideshows/{$slideshow->id}/play")
        ->and(route('slideshows.edit', $slideshow))->toEndWith("/slideshows/{$slideshow->id}/edit");

    $this->actingAs($this->member);

    $this->get('/slideshows/not-a-uuid')->assertNotFound();
    $this->get("/workspaces/{$this->workspace->id}/slideshows/{$slideshow->id}")->assertNotFound();
});

test('slideshows are created in the workspace that was current when the page was opened', function () {
    $this->actingAs($this->member);

    $component = Livewire::test('pages::slideshows.create')
        ->assertSee('Campus Screens')
        ->set('form.name', 'Welcome screens');

    $this->member->switchToWorkspace($this->member->personalWorkspace);

    $component->call('save')->assertHasNoErrors();

    expect($this->workspace->slideshows()->sole()->name)->toBe('Welcome screens');
});

test('guests sign in to create a slideshow', function () {
    $this->get(route('slideshows.create'))->assertRedirect(route('login'));
});

test('the slideshows page lists those of the current workspace and links to creating one', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['name' => 'Welcome screens']);
    Slide::factory()->for($slideshow)->count(2)->create();
    Slideshow::factory()->create(['name' => 'Elsewhere']);
    $this->actingAs($this->member);

    Livewire::test('pages::slideshows.index')
        ->assertSee(['Welcome screens', '2 slides'])
        ->assertDontSee('Elsewhere')
        ->assertSeeHtml('href="'.route('slideshows.show', $slideshow).'"')
        ->assertSeeHtml('href="'.route('slideshows.create').'"');
});

test('the slideshows page searches the current workspace by name or description, and keeps the search in the URL', function () {
    Slideshow::factory()->for($this->workspace)->create(['name' => 'Hall screens']);
    Slideshow::factory()->for($this->workspace)->create(['name' => 'Library', 'description' => 'Shown in the main hall']);
    Slideshow::factory()->for($this->workspace)->create(['name' => 'Cafeteria']);
    Slideshow::factory()->create(['name' => 'Hall elsewhere']);
    $this->actingAs($this->member);

    Livewire::withQueryParams(['search' => ' hall '])
        ->test('pages::slideshows.index')
        ->assertSee(['Hall screens', 'Library'])
        ->assertDontSee(['Cafeteria', 'Hall elsewhere'])
        ->set('search', 'nothing like this')
        ->assertSee('No slideshows match your search.');
});

test('an empty workspace invites to create a slideshow', function () {
    $this->actingAs($this->member);

    Livewire::test('pages::slideshows.index')
        ->assertSee('No slideshows yet.');
});

test('the slideshow page shows its slides and total duration, and copies its links from a dropdown', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['name' => 'Welcome screens', 'image_duration' => 30]);
    Slide::factory()->for($slideshow)->count(3)->create();
    Slide::factory()->video()->for($slideshow)->create();
    $this->actingAs($this->member);

    Livewire::test('pages::slideshows.show', ['slideshow' => $slideshow])
        ->assertSee(['Welcome screens', 'Private', '4 slides', '1m 30s', '+ 1 video played whole'])
        ->assertSeeHtml('href="'.route('slideshows.play', $slideshow).'"')
        ->assertSeeInOrder(['Share', 'Copy the link to its page', 'Copy the link to play it'])
        ->assertSeeHtml('navigator.clipboard.writeText(url)')
        ->assertSeeHtml("copy('".route('slideshows.show', $slideshow)."')")
        ->assertSeeHtml("copy('".route('slideshows.play', $slideshow)."')")
        ->assertDontSeeHtml(['@js', 'copyable']);
});

test('deleting a slideshow removes its files', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['name' => 'Welcome screens']);
    $slide = Slide::factory()->for($slideshow)->create();
    $this->actingAs($this->member);

    Livewire::test('pages::slideshows.show', ['slideshow' => $slideshow])
        ->assertSee('Delete Welcome screens?')
        ->call('delete')
        ->assertRedirect(route('workspaces.show', $this->workspace));

    expect(Slideshow::find($slideshow->id))->toBeNull()
        ->and(Slide::find($slide->id))->toBeNull();

    Storage::disk(config('slideshows.disk'))->assertMissing($slide->path);
});

test('deleting a workspace removes the files of its slideshows', function () {
    $slide = Slide::factory()->for(Slideshow::factory()->for($this->workspace))->create();

    $this->workspace->delete();

    expect(Slide::find($slide->id))->toBeNull();
    Storage::disk(config('slideshows.disk'))->assertMissing($slide->path);
});

test('non-members cannot change a slideshow through its pages', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    $slide = Slide::factory()->for($slideshow)->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::slideshows.show', ['slideshow' => $slideshow])->assertForbidden();
    Livewire::test('pages::slideshows.edit.media', ['slideshow' => $slideshow])->assertForbidden();
    Livewire::test('pages::slideshows.edit.order', ['slideshow' => $slideshow])->assertForbidden();

    expect($slide->fresh())->not->toBeNull();
});
