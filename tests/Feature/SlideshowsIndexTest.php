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

/**
 * Create a slideshow with a slide, of the given visibility.
 */
function playableSlideshow(Workspace $workspace, string $visibility, string $name = 'Welcome screens'): Slideshow
{
    $slideshow = Slideshow::factory()->for($workspace)->create(['name' => $name, 'visibility' => $visibility]);
    Slide::factory()->for($slideshow)->create();

    return $slideshow;
}

test('guests choose among the workspaces with public slideshows, which are counted', function (string $locale, string $description, string $count) {
    $open = Workspace::factory()->create(['name' => 'Campus Screens']);
    playableSlideshow($open, 'public');
    playableSlideshow($open, 'public');
    playableSlideshow($open, 'link');

    playableSlideshow(Workspace::factory()->create(['name' => 'Link Only']), 'link');
    playableSlideshow(Workspace::factory()->create(['name' => 'All Private']), 'private');
    Slideshow::factory()->public()->for(Workspace::factory()->create(['name' => 'Nothing To Play']))->create();

    $this->get(route('slideshows.index'), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee($description)
        ->assertSeeInOrder(['href="'.route('workspaces.show', $open).'"', 'Campus Screens', $count], escape: false)
        ->assertDontSee(['Link Only', 'All Private', 'Nothing To Play']);
})->with([
    'English' => ['en', 'Choose a workspace to see its public slideshows.', '2 slideshows'],
    'French' => ['fr', 'Choisissez un espace de travail pour voir ses diaporamas publics.', '2 diaporamas'],
]);

test('personal workspaces are not listed to guests, so their owner stays private', function () {
    playableSlideshow(User::factory()->create(['name' => 'Ada Lovelace'])->personalWorkspace, 'public', 'My holidays');

    $this->get(route('slideshows.index'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('No public slideshows yet.')
        ->assertDontSee(['My holidays', 'Ada Lovelace', 'Personal workspace']);
});

test('signed in, the page shows the current workspace only', function () {
    $member = User::factory()->create();
    playableSlideshow($member->personalWorkspace, 'private', 'My holidays');
    $workspace = Workspace::factory()->withMember($member)->create(['name' => 'Campus Screens']);
    playableSlideshow($workspace, 'private', 'Hall screens');
    playableSlideshow(Workspace::factory()->create(['name' => 'Library Displays']), 'public', 'Their public one');

    $this->actingAs($member)->get(route('slideshows.index'))
        ->assertOk()
        ->assertSee('My holidays')
        ->assertDontSee(['Hall screens', 'Their public one', 'Library Displays']);

    $member->switchToWorkspace($workspace);

    $this->get(route('slideshows.index'))
        ->assertOk()
        ->assertSee('Hall screens')
        ->assertDontSee(['My holidays', 'Their public one']);
});

test('the page stops showing the slideshows of a workspace I was removed from while it was open', function () {
    $member = User::factory()->create();
    $workspace = Workspace::factory()->withMember($member)->create();
    $member->switchToWorkspace($workspace);
    $this->actingAs($member);

    $component = Livewire::test('pages::slideshows.index');
    $workspace->members()->detach($member);

    $component->set('search', 'hall')->assertForbidden();
});

test('the header links to the slideshows for everyone', function () {
    $this->get(route('home'))->assertSee('href="'.route('slideshows.index').'"', escape: false);

    $this->actingAs(User::factory()->create())->get(route('home'))->assertSee('href="'.route('slideshows.index').'"', escape: false);
});
