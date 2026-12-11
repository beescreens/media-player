<?php

use App\Enums\SlideDurationMode;
use App\Enums\SlideshowTransition;
use App\Enums\SlideshowVisibility;
use App\Enums\SlideType;
use App\Models\Slide;
use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;
use App\Support\SlideshowUploads;
use Database\Factories\SlideFactory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

beforeEach(function () {
    Storage::fake(config('slideshows.disk'));
    config(['slideshows.upload_chunk_size' => 32]);

    $this->member = User::factory()->create();
    $this->workspace = Workspace::factory()->withMember($this->member)->create(['name' => 'Campus Screens']);
    $this->member->switchToWorkspace($this->workspace);
    $this->actingAs($this->member);
});

function pngContents(int $paddingKilobytes = 0): string
{
    return SlideFactory::png('#3b82f6').str_repeat("\0", $paddingKilobytes * 1024);
}

function mp4Contents(int $paddingKilobytes = 0): string
{
    return "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\0", 64 + $paddingKilobytes * 1024);
}

/**
 * Send a file to the upload endpoint the way the browser does, in pieces of
 * the configured size, and get the ID of the upload.
 */
function sendInChunks(TestCase $test, Slideshow $slideshow, string $name, string $contents): string
{
    $upload = (string) Str::uuid();
    $chunkSize = config('slideshows.upload_chunk_size');
    $chunks = str_split($contents, $chunkSize) ?: [''];

    foreach ($chunks as $index => $chunk) {
        $test->call('POST', route('slideshows.uploads.store', [$slideshow, $upload]), server: [
            'CONTENT_TYPE' => 'application/octet-stream',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CHUNK_INDEX' => $index,
            'HTTP_X_CHUNK_COUNT' => count($chunks),
            'HTTP_X_FILE_SIZE' => strlen($contents),
            'HTTP_X_FILE_NAME' => rawurlencode($name),
        ], content: $chunk)->assertOk();
    }

    return $upload;
}

test('the create page looks like the edit pages, with media and order available once created', function () {
    Livewire::test('pages::slideshows.create')
        ->assertSeeInOrder(['Campus Screens', 'New slideshow', 'New slideshow', 'General', 'Media', 'Order', 'Details', 'Visibility', 'Playback', 'Save'])
        ->assertSeeHtml('disabled')
        ->assertDontSeeHtml('/edit/media');
});

test('creating a slideshow saves it with the default durations, then opens its media', function () {
    $component = Livewire::test('pages::slideshows.create')
        ->assertSet('form.imageDuration', 10)
        ->assertSet('form.videoPlaysWhole', true)
        ->assertSet('form.videoDuration', 30)
        ->set('form.name', '  Welcome   screens ')
        ->set('form.visibility', 'link')
        ->set('form.transition', 'slide')
        ->call('save')
        ->assertHasNoErrors();

    $slideshow = $this->workspace->slideshows()->sole();

    $component->assertRedirect(route('slideshows.edit.media', $slideshow));

    expect($slideshow->name)->toBe('Welcome screens')
        ->and($slideshow->visibility)->toBe(SlideshowVisibility::Link)
        ->and($slideshow->transition)->toBe(SlideshowTransition::Slide)
        ->and($slideshow->image_duration)->toBe(10)
        ->and($slideshow->video_duration)->toBeNull();
});

test('the general information is validated', function (string $field, mixed $value) {
    Livewire::test('pages::slideshows.create')
        ->set('form.name', 'Welcome screens')
        ->set('form.videoPlaysWhole', false)
        ->set('form.videoDuration', 30)
        ->set("form.{$field}", $value)
        ->call('save')
        ->assertHasErrors("form.{$field}")
        ->assertSet('hasUnsavedChanges', true);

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

test('slideshows of a shared workspace can be public', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    Livewire::test('pages::slideshows.edit.general', ['slideshow' => $slideshow])
        ->assertDontSee('Only slideshows of shared workspaces can be public.')
        ->set('form.visibility', 'public')
        ->call('save')
        ->assertHasNoErrors();

    expect($slideshow->fresh()->visibility)->toBe(SlideshowVisibility::Public);
});

test('a new slideshow of a personal workspace can be shared by link but not public', function () {
    $this->member->switchToWorkspace($this->member->personalWorkspace);

    $component = Livewire::test('pages::slideshows.create')
        ->assertSee('Only slideshows of shared workspaces can be public.')
        ->set('form.name', 'My holidays')
        ->set('form.visibility', 'public')
        ->call('save')
        ->assertHasErrors('form.visibility');

    expect(Slideshow::count())->toBe(0);

    $component->set('form.visibility', 'link')->call('save')->assertHasNoErrors();

    expect($this->member->personalWorkspace->slideshows()->sole()->visibility)->toBe(SlideshowVisibility::Link);
});

test('an existing slideshow of a personal workspace cannot become public', function () {
    $slideshow = Slideshow::factory()->for($this->member->personalWorkspace)->create();

    Livewire::test('pages::slideshows.edit.general', ['slideshow' => $slideshow])
        ->assertSeeHtml('description="Only slideshows of shared workspaces can be public." disabled="disabled"')
        ->set('form.visibility', 'public')
        ->call('save')
        ->assertHasErrors('form.visibility')
        ->assertSee('The selected Visibility is invalid.');

    expect($slideshow->fresh()->visibility)->toBe(SlideshowVisibility::Private);
});

test('the general information is saved with the save button only', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['name' => 'Old name']);

    $component = Livewire::test('pages::slideshows.edit.general', ['slideshow' => $slideshow])
        ->set('form.name', 'Hall screens')
        ->set('form.videoPlaysWhole', false)
        ->set('form.videoDuration', 45);

    expect($slideshow->fresh()->name)->toBe('Old name');

    $component->call('save')
        ->assertHasNoErrors()
        ->assertSet('hasUnsavedChanges', false)
        ->assertSee('Edit Hall screens');

    expect($slideshow->fresh()->name)->toBe('Hall screens')
        ->and($slideshow->fresh()->video_duration)->toBe(45);
});

test('the edit pages warn before leaving with unsaved changes', function (string $page) {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    Livewire::test("pages::slideshows.edit.{$page}", ['slideshow' => $slideshow])
        ->assertSeeHtml('x-data="unsavedChanges(')
        ->assertSee('You have unsaved changes. Leave this page anyway?')
        ->assertSee('Save');
})->with(['general', 'media', 'order']);

test('uploaded images and videos wait for the save button, then become slides at the end', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    Slide::factory()->for($slideshow)->create();

    $poster = sendInChunks($this, $slideshow, 'poster.png', pngContents());
    $teaser = sendInChunks($this, $slideshow, 'teaser.mp4', mp4Contents());

    $component = Livewire::test('pages::slideshows.edit.media', ['slideshow' => $slideshow])
        ->call('addUpload', $poster, 'poster.png')
        ->call('addUpload', $teaser, 'teaser.mp4')
        ->assertHasNoErrors()
        ->assertSee(['poster.png', 'teaser.mp4', 'Added when saved'])
        ->assertSet('hasUnsavedChanges', true);

    expect($slideshow->slides()->count())->toBe(1);

    $component->call('save')
        ->assertSet('hasUnsavedChanges', false)
        ->assertDontSee('Added when saved');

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

    expect($slides[1]->path)->toEndWith('.png')
        ->and(Storage::disk(config('slideshows.disk'))->get($slides[1]->path))->toBe(pngContents());

    Storage::disk(config('slideshows.disk'))->assertMissing(SlideshowUploads::path($slideshow, $poster));
});

test('a pending file can be removed before saving', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    $poster = sendInChunks($this, $slideshow, 'poster.png', pngContents());

    Livewire::test('pages::slideshows.edit.media', ['slideshow' => $slideshow])
        ->call('addUpload', $poster, 'poster.png')
        ->call('removePending', 0)
        ->assertDontSee('poster.png')
        ->assertSet('hasUnsavedChanges', false)
        ->call('save');

    expect($slideshow->slides()->count())->toBe(0);
    Storage::disk(config('slideshows.disk'))->assertMissing(SlideshowUploads::path($slideshow, $poster));
});

test('files that are not accepted images or videos, or too large, are refused by name and deleted', function () {
    config(['slideshows.max_image_size' => 5, 'slideshows.max_video_size' => 10]);
    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    $uploads = [
        'notes.txt' => sendInChunks($this, $slideshow, 'notes.txt', 'Hello'),
        'huge.png' => sendInChunks($this, $slideshow, 'huge.png', pngContents(paddingKilobytes: 6)),
        'long.mp4' => sendInChunks($this, $slideshow, 'long.mp4', mp4Contents(paddingKilobytes: 9)),
        'fine.png' => sendInChunks($this, $slideshow, 'fine.png', pngContents()),
    ];

    Livewire::test('pages::slideshows.edit.media', ['slideshow' => $slideshow])
        ->call('addUpload', $uploads['notes.txt'], 'notes.txt')
        ->assertHasErrors('uploads')
        ->assertSee('notes.txt is neither an accepted image nor an accepted video.')
        ->call('addUpload', $uploads['huge.png'], 'huge.png')
        ->assertHasErrors('uploads')
        ->assertSee('huge.png is larger than')
        ->call('addUpload', $uploads['long.mp4'], 'long.mp4')
        ->call('addUpload', $uploads['fine.png'], 'fine.png')
        ->assertHasNoErrors()
        ->call('save');

    expect($slideshow->slides()->pluck('original_name')->all())->toBe(['long.mp4', 'fine.png']);
    Storage::disk(config('slideshows.disk'))->assertMissing(SlideshowUploads::path($slideshow, $uploads['notes.txt']));
});

test('slides marked for deletion are deleted with their file when saving, and can be kept again before', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    [$kept, $deleted] = Slide::factory()->for($slideshow)->count(2)->create();

    Livewire::test('pages::slideshows.edit.media', ['slideshow' => $slideshow])
        ->call('toggleDeletion', $kept->id)
        ->call('toggleDeletion', $deleted->id)
        ->assertSee('Deleted when saved')
        ->call('toggleDeletion', $kept->id)
        ->assertSet('deletions', [$deleted->id])
        ->call('save');

    expect($kept->fresh())->not->toBeNull()
        ->and($deleted->fresh())->toBeNull();

    Storage::disk(config('slideshows.disk'))->assertMissing($deleted->path);
});

test('slides are reordered by dragging, saved with the save button', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    [$first, $second, $third] = Slide::factory()->for($slideshow)->count(3)->create();

    $component = Livewire::test('pages::slideshows.edit.order', ['slideshow' => $slideshow])
        ->call('sort', $third->id, 0)
        ->assertSet('hasUnsavedChanges', true);

    expect($slideshow->slides()->pluck('id')->all())->toBe([$first->id, $second->id, $third->id]);

    $component->call('save')->assertSet('hasUnsavedChanges', false);

    expect($slideshow->slides()->pluck('id')->all())->toBe([$third->id, $first->id, $second->id]);
});

test('each slide can keep the default duration, have its own, or play a video whole', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['image_duration' => 8]);
    $image = Slide::factory()->for($slideshow)->create();
    $video = Slide::factory()->video()->for($slideshow)->create();

    Livewire::test('pages::slideshows.edit.order', ['slideshow' => $slideshow])
        ->assertSeeHtmlInOrder(['value="8"', 'disabled', 'placeholder="—"', 'disabled'])
        ->set("durations.{$image->id}.mode", 'custom')
        ->assertSet("durations.{$image->id}.seconds", 8)
        ->set("durations.{$image->id}.seconds", 25)
        ->set("durations.{$video->id}.mode", 'full')
        ->assertSee('Total duration: 25s')
        ->call('save')
        ->assertHasNoErrors();

    expect($image->fresh()->duration_mode)->toBe(SlideDurationMode::Custom)
        ->and($image->fresh()->duration)->toBe(25)
        ->and($video->fresh()->duration_mode)->toBe(SlideDurationMode::Full);
});

test('saving the order keeps the slides added since the page was opened, at the end with their durations', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    [$first, $second] = Slide::factory()->for($slideshow)->count(2)->create();

    $component = Livewire::test('pages::slideshows.edit.order', ['slideshow' => $slideshow])
        ->call('sort', $second->id, 0)
        ->set("durations.{$first->id}.mode", 'custom')
        ->set("durations.{$first->id}.seconds", 25);

    $added = Slide::factory()->for($slideshow)->lasting(40)->create(['original_name' => 'added-elsewhere.png']);

    $component->call('save')
        ->assertHasNoErrors()
        ->assertSet('hasUnsavedChanges', false)
        ->assertSee('added-elsewhere.png');

    expect($slideshow->slides()->pluck('id')->all())->toBe([$second->id, $first->id, $added->id])
        ->and($first->fresh()->duration)->toBe(25)
        ->and($added->fresh()->duration_mode)->toBe(SlideDurationMode::Custom)
        ->and($added->fresh()->duration)->toBe(40);
});

test('an image cannot play whole and durations stay within limits', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    $image = Slide::factory()->for($slideshow)->create();

    Livewire::test('pages::slideshows.edit.order', ['slideshow' => $slideshow])
        ->set("durations.{$image->id}.mode", 'full')
        ->assertHasErrors("durations.{$image->id}.mode")
        ->call('save')
        ->assertHasErrors("durations.{$image->id}.mode");

    Livewire::test('pages::slideshows.edit.order', ['slideshow' => $slideshow])
        ->set("durations.{$image->id}.mode", 'custom')
        ->set("durations.{$image->id}.seconds", 0)
        ->assertHasErrors("durations.{$image->id}.seconds")
        ->call('save');

    expect($image->fresh()->duration_mode)->toBe(SlideDurationMode::Default);
});

test('the edit pages have a side navigation between their sections', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['name' => 'Welcome screens']);

    Livewire::test('pages::slideshows.edit.order', ['slideshow' => $slideshow])
        ->assertSee(['Edit Welcome screens', 'General', 'Media', 'Order'])
        ->assertSeeHtml('href="'.route('slideshows.edit', $slideshow).'"')
        ->assertSeeHtml('href="'.route('slideshows.edit.media', $slideshow).'"')
        ->assertDontSee(['Back', 'Next', 'Finish']);
});

test('the media page shows one progress bar for the files being sent, in its language', function (string $locale, array $texts) {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();

    $this->get(route('slideshows.edit.media', $slideshow), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee('x-data="chunkedUploads(', escape: false)
        ->assertSee($texts, escape: false)
        ->assertSeeHtml(['data-flux-progress', 'x-on:click="cancel()"']);
})->with([
    'English' => ['en', ['Uploading file :current of :total', ':sent of :size', 'Sending :name', 'Cancel']],
    'French' => ['fr', ['Envoi du fichier :current sur :total', ':sent sur :size', 'Envoi de :name', 'Annuler']],
]);

test('the video duration is kept but not used while videos play in full', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create(['video_duration' => 45]);

    Livewire::test('pages::slideshows.edit.general', ['slideshow' => $slideshow])
        ->assertSet('form.videoPlaysWhole', false)
        ->assertSet('form.videoDuration', 45)
        ->set('form.videoPlaysWhole', true)
        ->set('form.videoDuration', '')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSeeHtml('disabled');

    expect($slideshow->fresh()->video_duration)->toBeNull();
});

test('the slides can be set to play in a random order', function () {
    $slideshow = Slideshow::factory()->for($this->workspace)->create();
    Slide::factory()->for($slideshow)->create();

    Livewire::test('pages::slideshows.edit.general', ['slideshow' => $slideshow])
        ->assertSet('form.shuffle', false)
        ->assertSee('Play the slides in a random order')
        ->set('form.shuffle', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($slideshow->fresh()->shuffle)->toBeTrue();

    Livewire::test('pages::slideshows.edit.order', ['slideshow' => $slideshow->fresh()])
        ->assertSee('This slideshow plays its slides in a random order.');

    Livewire::test('pages::slideshows.show', ['slideshow' => $slideshow->fresh()])
        ->assertSee('Random order');
});
