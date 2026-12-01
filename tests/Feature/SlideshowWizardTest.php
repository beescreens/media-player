<?php

use App\Enums\SlideDurationMode;
use App\Enums\SlideshowTransition;
use App\Enums\SlideshowVisibility;
use App\Enums\SlideType;
use App\Models\Slide;
use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;
use Database\Factories\SlideFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake(config('slideshows.disk'));

    $this->member = User::factory()->create();
    $this->workspace = Workspace::factory()->withMember($this->member)->create(['name' => 'Campus Screens']);
    $this->actingAs($this->member);
});

function pngUpload(string $name = 'photo.png', int $paddingKilobytes = 0): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, SlideFactory::png('#3b82f6').str_repeat("\0", $paddingKilobytes * 1024));
}

function mp4Upload(string $name = 'clip.mp4', int $paddingKilobytes = 0): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\0", 64 + $paddingKilobytes * 1024));
}

test('the first step creates the slideshow with the default durations, then opens the media step', function () {
    $component = Livewire::test('pages::slideshows.create', ['workspace' => $this->workspace])
        ->assertSet('form.imageDuration', 10)
        ->assertSet('form.videoDurationMode', 'full')
        ->set('form.name', '  Welcome   screens ')
        ->set('form.visibility', 'link')
        ->set('form.transition', 'slide')
        ->call('create')
        ->assertHasNoErrors();

    $slideshow = $this->workspace->slideshows()->sole();

    $component->assertRedirect(route('slideshows.settings.media', [$slideshow, 'wizard' => 1]));

    expect($slideshow->name)->toBe('Welcome screens')
        ->and($slideshow->visibility)->toBe(SlideshowVisibility::Link)
        ->and($slideshow->transition)->toBe(SlideshowTransition::Slide)
        ->and($slideshow->image_duration)->toBe(10)
        ->and($slideshow->video_duration)->toBeNull();
});

test('the general information is validated', function (string $field, mixed $value) {
    Livewire::test('pages::slideshows.create', ['workspace' => $this->workspace])
        ->set('form.name', 'Welcome screens')
        ->set('form.videoDurationMode', 'fixed')
        ->set('form.videoDuration', 30)
        ->set("form.{$field}", $value)
        ->call('create')
        ->assertHasErrors("form.{$field}");

    expect(Slideshow::count())->toBe(0);
})->with([
    'name required' => ['name', ''],
    'name too long' => ['name', str_repeat('a', 256)],
    'unknown visibility' => ['visibility', 'everyone'],
    'unknown transition' => ['transition', 'spin'],
    'image duration missing' => ['imageDuration', ''],
    'image duration too short' => ['imageDuration', 0],
    'image duration too long' => ['imageDuration', 3601],
    'fixed video duration missing' => ['videoDuration', ''],
]);

test('a fixed default video duration is saved, and the whole video when chosen again', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    Livewire::test('pages::slideshows.settings.general', ['slideshow' => $slideshow])
        ->set('form.videoDurationMode', 'fixed')
        ->set('form.videoDuration', 45)
        ->call('save')
        ->assertHasNoErrors();

    expect($slideshow->fresh()->video_duration)->toBe(45);

    Livewire::test('pages::slideshows.settings.general', ['slideshow' => $slideshow->fresh()])
        ->assertSet('form.videoDuration', 45)
        ->set('form.videoDurationMode', 'full')
        ->call('next')
        ->assertRedirect(route('slideshows.settings.media', [$slideshow, 'wizard' => 1]));

    expect($slideshow->fresh()->video_duration)->toBeNull();
});

test('uploaded images and videos become slides at the end of the slideshow', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    Slide::factory()->for($slideshow)->create();

    Livewire::test('pages::slideshows.settings.media', ['slideshow' => $slideshow])
        ->set('uploads', [pngUpload('poster.png'), mp4Upload('teaser.mp4')])
        ->assertHasNoErrors()
        ->assertSee(['poster.png', 'teaser.mp4']);

    $slides = $slideshow->slides()->get();

    expect($slides->pluck('original_name')->slice(1)->values()->all())->toBe(['poster.png', 'teaser.mp4'])
        ->and($slides->pluck('position')->all())->toBe([0, 1, 2])
        ->and($slides[1]->type)->toBe(SlideType::Image)
        ->and($slides[2]->type)->toBe(SlideType::Video)
        ->and($slides[2]->mime_type)->toBe('video/mp4');

    foreach ($slides as $slide) {
        expect($slide->path)->toStartWith("slideshows/{$slideshow->id}/");
        Storage::disk(config('slideshows.disk'))->assertExists($slide->path);
    }
});

test('files that are not accepted images or videos, or too large, are refused by name', function () {
    config(['slideshows.max_image_size' => 5, 'slideshows.max_video_size' => 10]);
    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    Livewire::test('pages::slideshows.settings.media', ['slideshow' => $slideshow])
        ->set('uploads', [
            UploadedFile::fake()->createWithContent('notes.txt', 'Hello'),
            pngUpload('huge.png', paddingKilobytes: 6),
            mp4Upload('long.mp4', paddingKilobytes: 11),
            pngUpload('fine.png'),
        ])
        ->assertHasErrors('uploads')
        ->assertSee([
            'notes.txt is neither an accepted image nor an accepted video.',
            'huge.png is larger than',
            'long.mp4 is larger than',
        ]);

    expect($slideshow->slides()->pluck('original_name')->all())->toBe(['fine.png']);
});

test('deleting a slide removes its file and asks for confirmation first', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    $slide = Slide::factory()->for($slideshow)->create(['original_name' => 'poster.png']);

    Livewire::test('pages::slideshows.settings.media', ['slideshow' => $slideshow])
        ->assertSeeHtml('data-modal="delete-slide-'.$slide->id.'"')
        ->assertSee('Delete poster.png?')
        ->call('deleteSlide', $slide->id);

    expect($slide->fresh())->toBeNull();
    Storage::disk(config('slideshows.disk'))->assertMissing($slide->path);
});

test('slides are reordered by dragging', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    [$first, $second, $third] = Slide::factory()->for($slideshow)->count(3)->create();

    Livewire::test('pages::slideshows.settings.order', ['slideshow' => $slideshow])
        ->call('sort', $third->id, 0);

    expect($slideshow->slides()->pluck('id')->all())->toBe([$third->id, $first->id, $second->id]);
});

test('each slide can keep the default duration, have its own, or play a video whole', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['image_duration' => 8]);
    $image = Slide::factory()->for($slideshow)->create();
    $video = Slide::factory()->video()->for($slideshow)->create();

    Livewire::test('pages::slideshows.settings.order', ['slideshow' => $slideshow])
        ->assertSee(['Default (8s)', 'Default (whole video)'])
        ->set("durations.{$image->id}.mode", 'custom')
        ->assertSet("durations.{$image->id}.seconds", 8)
        ->set("durations.{$image->id}.seconds", 25)
        ->set("durations.{$video->id}.mode", 'full')
        ->assertHasNoErrors()
        ->assertSee('Total duration: 25s');

    expect($image->fresh()->duration_mode)->toBe(SlideDurationMode::Custom)
        ->and($image->fresh()->duration)->toBe(25)
        ->and($video->fresh()->duration_mode)->toBe(SlideDurationMode::Full);
});

test('an image cannot play whole and durations stay within limits', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    $image = Slide::factory()->for($slideshow)->create();

    Livewire::test('pages::slideshows.settings.order', ['slideshow' => $slideshow])
        ->set("durations.{$image->id}.mode", 'full')
        ->assertHasErrors('mode');

    Livewire::test('pages::slideshows.settings.order', ['slideshow' => $slideshow])
        ->set("durations.{$image->id}.mode", 'custom')
        ->set("durations.{$image->id}.seconds", 0)
        ->assertHasErrors('seconds');

    expect($image->fresh()->duration_mode)->toBe(SlideDurationMode::Custom)
        ->and($image->fresh()->duration)->toBe(10);
});

test('finishing the wizard opens the slideshow', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    Livewire::test('pages::slideshows.settings.order', ['slideshow' => $slideshow])
        ->call('finish')
        ->assertRedirect(route('slideshows.show', $slideshow));
});

test('the steps are shown in order while creating, linked once the slideshow exists', function () {
    Livewire::test('pages::slideshows.create', ['workspace' => $this->workspace])
        ->assertSeeInOrder(['1', 'General', '2', 'Media', '3', 'Order'])
        ->assertDontSeeHtml('/settings/media');

    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    Livewire::withQueryParams(['wizard' => 1])
        ->test('pages::slideshows.settings.media', ['slideshow' => $slideshow])
        ->assertSeeHtml('aria-current="step"')
        ->assertSeeHtml('href="'.route('slideshows.settings', [$slideshow, 'wizard' => 1]).'"')
        ->assertSeeHtml('href="'.route('slideshows.settings.order', [$slideshow, 'wizard' => 1]).'"')
        ->assertSee(['Back', 'Next']);
});

test('without the wizard, the pages are the slideshow settings with a side navigation', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['name' => 'Welcome screens']);

    Livewire::test('pages::slideshows.settings.order', ['slideshow' => $slideshow])
        ->assertSee(['Settings of Welcome screens', 'General', 'Media', 'Order'])
        ->assertSeeHtml('href="'.route('slideshows.settings.media', $slideshow).'"')
        ->assertDontSeeHtml('aria-current="step"')
        ->assertDontSee(['Back', 'Finish']);

    Livewire::test('pages::slideshows.settings.general', ['slideshow' => $slideshow])
        ->assertSee('Save')
        ->assertDontSee('Next');
});
