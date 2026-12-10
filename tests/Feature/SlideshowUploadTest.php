<?php

use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;
use App\Support\SlideshowUploads;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

beforeEach(function () {
    Storage::fake(config('slideshows.disk'));
    config(['slideshows.upload_chunk_size' => 4]);

    $this->member = User::factory()->create();
    $this->slideshow = Slideshow::factory()->for(Workspace::factory()->withMember($this->member))->create();
    $this->upload = (string) Str::uuid();
});

/**
 * Send one piece of a file to the upload endpoint.
 */
function sendChunk(TestCase $test, Slideshow $slideshow, string $upload, int $index, int $count, int $size, string $chunk, string $name = 'poster.png'): TestResponse
{
    return $test->call('POST', "/slideshows/{$slideshow->id}/uploads/{$upload}", server: [
        'CONTENT_TYPE' => 'application/octet-stream',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_CHUNK_INDEX' => $index,
        'HTTP_X_CHUNK_COUNT' => $count,
        'HTTP_X_FILE_SIZE' => $size,
        'HTTP_X_FILE_NAME' => rawurlencode($name),
    ], content: $chunk);
}

test('a file sent in pieces is put back together in order', function () {
    $this->actingAs($this->member);

    sendChunk($this, $this->slideshow, $this->upload, 0, 3, 10, 'abcd')->assertOk()->assertJson(['received' => 1, 'count' => 3]);
    sendChunk($this, $this->slideshow, $this->upload, 1, 3, 10, 'efgh')->assertOk();
    sendChunk($this, $this->slideshow, $this->upload, 2, 3, 10, 'ij')->assertOk()->assertJson(['received' => 3]);

    expect(SlideshowUploads::disk()->get(SlideshowUploads::path($this->slideshow, $this->upload)))->toBe('abcdefghij');
});

test('pieces sent out of order, of the wrong size or with wrong counts are refused', function () {
    $this->actingAs($this->member);

    sendChunk($this, $this->slideshow, $this->upload, 1, 3, 10, 'efgh')->assertStatus(409);

    sendChunk($this, $this->slideshow, $this->upload, 0, 3, 10, 'abcd')->assertOk();
    sendChunk($this, $this->slideshow, $this->upload, 2, 3, 10, 'ij')->assertStatus(409);
    sendChunk($this, $this->slideshow, $this->upload, 1, 3, 10, 'ef')->assertStatus(400);
    sendChunk($this, $this->slideshow, $this->upload, 1, 2, 10, 'efgh')->assertStatus(400);
});

test('a file larger than the largest accepted size is refused before being sent, naming it', function () {
    config(['slideshows.max_image_size' => 1024, 'slideshows.max_video_size' => 2048]);
    $this->actingAs($this->member);
    $size = 2048 * 1024 + 1;

    sendChunk($this, $this->slideshow, $this->upload, 0, (int) ceil($size / 4), $size, 'abcd', 'Grand écran.mp4')
        ->assertStatus(422)
        ->assertJson(['message' => 'Grand écran.mp4 is larger than 2 MB.']);

    expect(SlideshowUploads::disk()->exists(SlideshowUploads::path($this->slideshow, $this->upload)))->toBeFalse();
});

test('only the people who can edit the slideshow can upload to it or see the uploads', function () {
    $this->actingAs(User::factory()->create());

    sendChunk($this, $this->slideshow, $this->upload, 0, 1, 4, 'abcd')->assertForbidden();
    $this->get(route('slideshows.uploads.show', [$this->slideshow, $this->upload]))->assertForbidden();

    $this->app['auth']->logout();

    sendChunk($this, $this->slideshow, $this->upload, 0, 1, 4, 'abcd')->assertUnauthorized();
});

test('upload IDs must be UUIDs, so they can never reach other paths', function () {
    $this->actingAs($this->member);

    sendChunk($this, $this->slideshow, '..%2F..%2Fslideshows', 0, 1, 4, 'abcd')->assertNotFound();
    sendChunk($this, $this->slideshow, 'not-a-uuid', 0, 1, 4, 'abcd')->assertNotFound();
});

test('a finished upload is shown for its preview', function () {
    $this->actingAs($this->member);
    SlideshowUploads::disk()->put(SlideshowUploads::path($this->slideshow, $this->upload), 'abcd');

    $this->get(route('slideshows.uploads.show', [$this->slideshow, $this->upload]))->assertOk();
    $this->get(route('slideshows.uploads.show', [$this->slideshow, (string) Str::uuid()]))->assertNotFound();
});

test('uploads abandoned for a day are deleted when a new upload starts', function () {
    $this->actingAs($this->member);
    $disk = SlideshowUploads::disk();
    $old = SlideshowUploads::path($this->slideshow, (string) Str::uuid());
    $recent = SlideshowUploads::path($this->slideshow, (string) Str::uuid());
    $disk->put($old, 'old');
    $disk->put($recent, 'recent');
    touch($disk->path($old), now()->subDays(2)->getTimestamp());

    sendChunk($this, $this->slideshow, $this->upload, 0, 1, 4, 'abcd')->assertOk();

    expect($disk->exists($old))->toBeFalse()
        ->and($disk->exists($recent))->toBeTrue();
});

test('deleting a slideshow deletes its unsaved uploads', function () {
    SlideshowUploads::disk()->put(SlideshowUploads::path($this->slideshow, $this->upload), 'abcd');

    $this->slideshow->delete();

    expect(SlideshowUploads::disk()->exists(SlideshowUploads::path($this->slideshow, $this->upload)))->toBeFalse();
});

test('a cancelled upload is deleted, by the people who can edit the slideshow only', function () {
    $path = SlideshowUploads::path($this->slideshow, $this->upload);
    SlideshowUploads::disk()->put($path, 'abcd');

    $this->actingAs(User::factory()->create())
        ->deleteJson(route('slideshows.uploads.destroy', [$this->slideshow, $this->upload]))
        ->assertForbidden();

    expect(SlideshowUploads::disk()->exists($path))->toBeTrue();

    $this->actingAs($this->member)
        ->deleteJson(route('slideshows.uploads.destroy', [$this->slideshow, $this->upload]))
        ->assertNoContent();

    expect(SlideshowUploads::disk()->exists($path))->toBeFalse();

    $this->deleteJson(route('slideshows.uploads.destroy', [$this->slideshow, (string) Str::uuid()]))->assertNoContent();
});
