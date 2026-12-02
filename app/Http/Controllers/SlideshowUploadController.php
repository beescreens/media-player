<?php

namespace App\Http\Controllers;

use App\Models\Slideshow;
use App\Support\SlideshowUploads;
use Illuminate\Http\File;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Receive the files added to a slideshow in pieces, one request per piece, so
 * an upload never exceeds PHP's "upload_max_filesize" or "post_max_size",
 * however big the file and however many files are chosen. The browser side is
 * resources/js/chunked-uploads.js; the media page then adds the finished file.
 *
 * Replace with Livewire's chunked uploads once released (see App\Support\SlideshowUploads).
 */
class SlideshowUploadController extends Controller
{
    /**
     * Append a piece to an upload. Pieces arrive in order, as the raw request
     * body, with their position in the "X-Chunk-Index" header, the number of
     * pieces in "X-Chunk-Count" and the size of the whole file in "X-File-Size".
     */
    public function store(Request $request, Slideshow $slideshow, string $upload): JsonResponse
    {
        $index = (int) $request->header('X-Chunk-Index');
        $count = (int) $request->header('X-Chunk-Count');
        $size = (int) $request->header('X-File-Size');
        $chunkSize = config('slideshows.upload_chunk_size');

        abort_unless($count >= 1 && $index >= 0 && $index < $count && $count === max(1, (int) ceil($size / $chunkSize)), 400);

        if ($size > SlideshowUploads::maxBytes()) {
            return response()->json([
                'message' => __('ui.slideshows.media.too_large', [
                    'name' => rawurldecode((string) $request->header('X-File-Name')),
                    'size' => SlideshowUploads::maxBytes() / 1024 / 1024,
                ]),
            ], 422);
        }

        $disk = SlideshowUploads::disk();
        $path = SlideshowUploads::path($slideshow, $upload);

        if ($index === 0) {
            SlideshowUploads::deleteAbandoned();
            $disk->put($path, '');
        }

        abort_unless($disk->exists($path) && $disk->size($path) === $index * $chunkSize, 409);

        $chunk = $request->getContent();
        $expectedLength = $index === $count - 1 ? $size - $index * $chunkSize : $chunkSize;

        abort_unless(strlen($chunk) === $expectedLength, 400);

        file_put_contents($disk->path($path), $chunk, FILE_APPEND | LOCK_EX);

        return response()->json(['received' => $index + 1, 'count' => $count]);
    }

    /**
     * Delete an upload cancelled before it was finished.
     */
    public function destroy(Slideshow $slideshow, string $upload): Response
    {
        SlideshowUploads::disk()->delete(SlideshowUploads::path($slideshow, $upload));

        return response()->noContent();
    }

    /**
     * Show a finished upload, for its preview on the media page.
     */
    public function show(Slideshow $slideshow, string $upload): BinaryFileResponse
    {
        $disk = SlideshowUploads::disk();
        $path = SlideshowUploads::path($slideshow, $upload);

        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => (new File($disk->path($path)))->getMimeType(),
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
