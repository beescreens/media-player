<?php

namespace App\Support;

use App\Enums\SlideType;
use App\Models\Slideshow;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * The files being uploaded to a slideshow, sent in pieces so uploads do not
 * depend on PHP's upload limits (see SlideshowUploadController). A finished
 * file waits on the slideshows disk until the slideshow is saved.
 *
 * Replace with Livewire's chunked uploads once released: Livewire 4.4 sends all
 * selected files in a single request, which PHP's limits refuse. Its upcoming
 * chunked uploads (documented for 4.x, not released yet) would make this class,
 * SlideshowUploadController, resources/js/chunked-uploads.js and the "uploads"
 * routes unnecessary: the media page would go back to `wire:model` with
 * Livewire's WithFileUploads.
 */
class SlideshowUploads
{
    /**
     * Abandoned uploads are deleted after this many seconds.
     */
    private const int LIFETIME = 60 * 60 * 24;

    public static function disk(): Filesystem
    {
        return Storage::disk(config('slideshows.disk'));
    }

    /**
     * Get the path of an upload on the slideshows disk. The ID comes from the
     * browser, so only UUIDs are accepted (see the "upload" route pattern).
     */
    public static function path(Slideshow $slideshow, string $upload): string
    {
        return config('slideshows.upload_directory').'/'.$slideshow->getKey().'/'.$upload;
    }

    /**
     * Get the largest file size accepted, in bytes: the larger of the image and video limits.
     */
    public static function maxBytes(): int
    {
        return max(config('slideshows.max_image_size'), config('slideshows.max_video_size')) * 1024;
    }

    /**
     * Get whether the file is an accepted image or video, from its content, or null when it is neither.
     */
    public static function typeOf(File $file): ?SlideType
    {
        foreach (SlideType::cases() as $type) {
            $extensions = config('slideshows.'.$type->value.'_mimes');

            if (Validator::make(['file' => $file], ['file' => ['mimes:'.implode(',', $extensions)]])->passes()) {
                return $type;
            }
        }

        return null;
    }

    /**
     * Get why the file cannot be added, naming it, or null when it can.
     */
    public static function errorFor(File $file, string $name): ?string
    {
        $type = self::typeOf($file);

        if ($type === null) {
            return __('ui.slideshows.media.invalid_type', ['name' => $name]);
        }

        $maxKilobytes = config('slideshows.max_'.$type->value.'_size');

        if ($file->getSize() > $maxKilobytes * 1024) {
            return __('ui.slideshows.media.too_large', ['name' => $name, 'size' => $maxKilobytes / 1024]);
        }

        return null;
    }

    /**
     * Delete the uploads nobody saved within a day.
     */
    public static function deleteAbandoned(): void
    {
        $disk = self::disk();
        $directory = config('slideshows.upload_directory');

        foreach ($disk->allFiles($directory) as $path) {
            if ($disk->lastModified($path) < time() - self::LIFETIME) {
                $disk->delete($path);
            }
        }

        foreach ($disk->directories($directory) as $slideshowDirectory) {
            if ($disk->allFiles($slideshowDirectory) === []) {
                $disk->deleteDirectory($slideshowDirectory);
            }
        }
    }
}
