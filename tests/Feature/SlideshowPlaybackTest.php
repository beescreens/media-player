<?php

use App\Models\Slide;
use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('slideshows.disk'));

    $this->member = User::factory()->create();
    $this->workspace = Workspace::factory()->withMember($this->member)->create();
});

test('a private slideshow plays for members and administrators only', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['name' => 'Hall screens']);
    $slide = Slide::factory()->for($slideshow)->create();

    foreach ([$this->member, User::factory()->admin()->create()] as $user) {
        $this->actingAs($user)->get(route('slideshows.play', $slideshow))->assertOk()->assertSee('Hall screens');
        $this->actingAs($user)->get($slide->url())->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    $outsider = User::factory()->create();

    $this->actingAs($outsider)->get(route('slideshows.play', $slideshow))->assertForbidden();
    $this->actingAs($outsider)->get($slide->url())->assertForbidden();
});

test('a guest opening a private slideshow signs in first, then comes back to it', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    $slide = Slide::factory()->for($slideshow)->create();

    $this->get(route('slideshows.play', $slideshow))->assertRedirect(route('login'));

    expect(session('url.intended'))->toBe(route('slideshows.play', $slideshow));

    $this->get($slide->url())->assertForbidden();
});

test('slideshows shared by link or public play for everyone, signed in or not', function (string $visibility) {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['visibility' => $visibility]);
    $slide = Slide::factory()->for($slideshow)->create();

    $this->get(route('slideshows.play', $slideshow))->assertOk();
    $this->get($slide->url())->assertOk();

    $this->actingAs(User::factory()->create())->get(route('slideshows.play', $slideshow))->assertOk();
})->with(['link', 'public']);

test('the preview follows the same rules as the player', function () {
    $private = Slideshow::factory()->for($this->workspace)->create(['name' => 'Hall screens']);

    $this->get(route('slideshows.show', $private))->assertRedirect(route('login'));
    expect(session('url.intended'))->toBe(route('slideshows.show', $private));

    $this->actingAs(User::factory()->create())->get(route('slideshows.show', $private))->assertForbidden();
    $this->actingAs($this->member)->get(route('slideshows.show', $private))->assertOk()->assertSee('Hall screens');
});

test('people outside the workspace see the preview without the management actions', function () {
    $slideshow = Slideshow::factory()->link()->for($this->workspace)->create(['name' => 'Hall screens']);
    Slide::factory()->for($slideshow)->create();

    $this->get(route('slideshows.show', $slideshow), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee(['Hall screens', '1 slide', 'Play'])
        ->assertSee('href="'.route('slideshows.play', $slideshow).'"', escape: false)
        ->assertSee('Copy the link to play it')
        ->assertDontSee('Delete')
        ->assertDontSee('href="'.route('slideshows.edit', $slideshow).'"', escape: false);

    $this->actingAs($this->member)->get(route('slideshows.show', $slideshow), ['Accept-Language' => 'en'])
        ->assertSee(['Delete', 'Copy the link to its page', 'Copy the link to play it'])
        ->assertSee('href="'.route('slideshows.edit', $slideshow).'"', escape: false);
});

test('visitors only see the workspace of a public slideshow', function (string $visibility, bool $namesWorkspace) {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['visibility' => $visibility]);
    Slide::factory()->for($slideshow)->create();
    Slide::factory()->for(Slideshow::factory()->public()->for($this->workspace))->create();

    $this->get(route('slideshows.show', $slideshow))
        ->assertOk()
        ->{$namesWorkspace ? 'assertSee' : 'assertDontSee'}('href="'.route('workspaces.show', $this->workspace).'"', escape: false)
        ->{$namesWorkspace ? 'assertSee' : 'assertDontSee'}($this->workspace->name);
})->with([
    'public' => ['public', true],
    'link only' => ['link', false],
]);

test('a public slideshow of a personal workspace plays without saying where it comes from', function () {
    $slideshow = Slideshow::factory()->public()->for($this->member->personalWorkspace)->create();
    Slide::factory()->for($slideshow)->create();

    $this->get(route('slideshows.show', $slideshow))->assertOk()->assertDontSeeHtml('data-flux-breadcrumbs');
    $this->get(route('slideshows.play', $slideshow))->assertOk();
});

test('a slide is only served through its own slideshow', function () {
    $slideshow = Slideshow::factory()->link()->for($this->workspace)->create();
    $otherSlide = Slide::factory()->for(Slideshow::factory()->for($this->workspace))->create();

    $this->get(route('slideshows.media', ['slideshow' => $slideshow, 'slide' => $otherSlide]))->assertNotFound();
});

test('the player gets each slide with its duration, null for a video playing whole', function () {
    $slideshow = Slideshow::factory()->link()->for($this->workspace)->create(['image_duration' => 7, 'video_duration' => null, 'transition' => 'slide']);
    $image = Slide::factory()->for($slideshow)->create();
    $customImage = Slide::factory()->for($slideshow)->lasting(20)->create();
    $video = Slide::factory()->video()->for($slideshow)->create();

    expect($slideshow->playerSlides())->toBe([
        ['id' => $image->id, 'type' => 'image', 'url' => $image->url(), 'duration' => 7],
        ['id' => $customImage->id, 'type' => 'image', 'url' => $customImage->url(), 'duration' => 20],
        ['id' => $video->id, 'type' => 'video', 'url' => $video->url(), 'duration' => null],
    ]);

    $slideshow->update(['video_duration' => 30]);

    expect($slideshow->fresh()->durationFor($video))->toBe(30)
        ->and($slideshow->fresh()->totalDuration())->toBe(['seconds' => 57, 'full_videos' => 0]);

    $this->get(route('slideshows.play', $slideshow))
        ->assertOk()
        ->assertSee('x-data="slideshowPlayer(', escape: false)
        ->assertSee('\u0022transition\u0022:\u0022slide\u0022', escape: false);
});

test('an empty slideshow says so in the player', function () {
    $slideshow = Slideshow::factory()->link()->for($this->workspace)->create();

    $this->get(route('slideshows.play', $slideshow), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('This slideshow has no slides yet.');
});

test('the player lists its keyboard shortcuts', function (string $locale, array $texts) {
    $slideshow = Slideshow::factory()->link()->for($this->workspace)->create();
    Slide::factory()->for($slideshow)->create();

    $this->get(route('slideshows.play', $slideshow), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee('x-on:keydown.window="onKey($event)"', escape: false)
        ->assertSeeInOrder($texts);
})->with([
    'English' => ['en', ['Keyboard shortcuts', 'Page Down', 'Next slide', 'Page Up', 'Previous slide', 'Space', 'Pause or play', 'Full screen', 'Home', 'First slide', 'End', 'Last slide']],
    'French' => ['fr', ['Raccourcis clavier', 'Page suiv.', 'Diapositive suivante', 'Espace', 'Pause ou lecture', 'Début', 'Première diapositive']],
]);

test('the player knows whether to shuffle the slides', function (bool $shuffle) {
    $slideshow = Slideshow::factory()->link()->for($this->workspace)->create(['shuffle' => $shuffle]);
    Slide::factory()->for($slideshow)->create();

    $this->get(route('slideshows.play', $slideshow))
        ->assertOk()
        ->assertSee('\\u0022shuffle\\u0022:'.($shuffle ? 'true' : 'false'), escape: false);
})->with([true, false]);
