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

test('everyone sees the public slideshows that have slides, and nothing else', function () {
    $workspace = Workspace::factory()->create(['name' => 'Campus Screens']);

    foreach (['Public one' => 'public', 'Link one' => 'link', 'Private one' => 'private'] as $name => $visibility) {
        Slide::factory()->for(Slideshow::factory()->for($workspace)->create(['name' => $name, 'visibility' => $visibility]))->create();
    }

    Slideshow::factory()->public()->for($workspace)->create(['name' => 'Empty public one']);

    $this->get(route('slideshows.index'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee(['Slideshows', 'Public one', 'Campus Screens'])
        ->assertDontSee(['Link one', 'Private one', 'Empty public one']);

    $this->actingAs(User::factory()->create())->get(route('slideshows.index'))->assertOk()->assertSee('Public one');
});

test('public slideshows open their preview', function () {
    $slideshow = Slideshow::factory()->public()->create();
    Slide::factory()->for($slideshow)->create();

    $this->get(route('slideshows.index'))->assertSee('href="'.route('slideshows.show', $slideshow).'"', escape: false);
});

test('signed in, my slideshows come first, then the public slideshows of others', function () {
    $member = User::factory()->create(['name' => 'Ada Lovelace']);
    $workspace = Workspace::factory()->withMember($member)->create(['name' => 'Campus Screens']);
    Slideshow::factory()->for($workspace)->create(['name' => 'My private one']);
    Slide::factory()->for(Slideshow::factory()->public()->for($workspace)->create(['name' => 'My public one']))->create();
    Slideshow::factory()->for($member->personalWorkspace)->create(['name' => 'My personal one']);
    Slide::factory()->for(Slideshow::factory()->public()->create(['name' => 'Their public one']))->create();
    Slide::factory()->for(Slideshow::factory()->link()->create(['name' => 'Their link one']))->create();

    $response = $this->actingAs($member)->get(route('slideshows.index'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSeeInOrder(['My slideshows', 'My personal one', 'Personal workspace', 'My private one', 'Campus Screens', 'My public one', 'Public slideshows', 'Their public one'])
        ->assertDontSee('Their link one');

    expect(substr_count($response->getContent(), 'My public one'))->toBe(1);
});

test('guests only see the public slideshows', function () {
    Slide::factory()->for(Slideshow::factory()->public()->create(['name' => 'Their public one']))->create();

    $this->get(route('slideshows.index'), ['Accept-Language' => 'en'])
        ->assertSee(['Public slideshows', 'Their public one'])
        ->assertDontSee('My slideshows');
});

test('the workspace of a personal slideshow is not named, so its owner stays private', function () {
    $owner = User::factory()->create(['name' => 'Ada Lovelace']);
    $slideshow = Slideshow::factory()->public()->for($owner->personalWorkspace)->create(['name' => 'My holidays']);
    Slide::factory()->for($slideshow)->create();

    $this->get(route('slideshows.index'), ['Accept-Language' => 'en'])
        ->assertSee('My holidays')
        ->assertDontSee(['Ada Lovelace', 'Personal workspace']);
});

test('the header links to the public slideshows', function () {
    $this->get(route('home'))->assertSee('href="'.route('slideshows.index').'"', escape: false);
});

test('the search filters both lists by name or description, and is kept in the URL', function () {
    $member = User::factory()->create();
    $workspace = Workspace::factory()->withMember($member)->create();
    Slideshow::factory()->for($workspace)->create(['name' => 'Hall screens']);
    Slideshow::factory()->for($workspace)->create(['name' => 'Library', 'description' => 'Shown in the main hall']);
    Slideshow::factory()->for($workspace)->create(['name' => 'Cafeteria']);
    Slide::factory()->for(Slideshow::factory()->public()->create(['name' => 'Hall of fame']))->create();
    Slide::factory()->for(Slideshow::factory()->public()->create(['name' => 'Garden']))->create();
    $this->actingAs($member);

    Livewire::withQueryParams(['search' => ' hall '])
        ->test('pages::slideshows.index')
        ->assertSee(['Hall screens', 'Library', 'Hall of fame'])
        ->assertDontSee(['Cafeteria', 'Garden'])
        ->set('search', 'nothing like this')
        ->assertSee('No slideshows match your search.')
        ->assertSet('search', 'nothing like this');
});
