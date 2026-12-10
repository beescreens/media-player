<?php

namespace App\Models;

use App\Enums\SlideDurationMode;
use App\Enums\SlideType;
use Database\Factories\SlideFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * An image or a video of a slideshow. A new slide goes at the end of the slideshow.
 *
 * The `duration` is in seconds and only used when the `duration_mode` is custom.
 */
#[Fillable(['type', 'path', 'original_name', 'mime_type', 'size', 'position', 'duration_mode', 'duration'])]
class Slide extends Model
{
    /** @use HasFactory<SlideFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Slide $slide): void {
            $slide->position ??= (static::query()->where('slideshow_id', $slide->slideshow_id)->max('position') ?? -1) + 1;
        });

        static::deleted(function (Slide $slide): void {
            Storage::disk(config('slideshows.disk'))->delete($slide->path);
        });
    }

    /**
     * @return BelongsTo<Slideshow, $this>
     */
    public function slideshow(): BelongsTo
    {
        return $this->belongsTo(Slideshow::class);
    }

    /**
     * Get the URL the file is served at, through the player's access rules.
     */
    public function url(): string
    {
        return route('slideshows.media', ['slideshow' => $this->slideshow, 'slide' => $this]);
    }

    /**
     * Get the size of the file for people, e.g. "2.4 MB".
     */
    public function formattedSize(): string
    {
        return self::formatSize($this->size);
    }

    /**
     * Format a number of bytes for people, e.g. "2.4 MB".
     */
    public static function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $bytes;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, $unit === 0 ? 0 : 1).' '.$units[$unit];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SlideType::class,
            'duration_mode' => SlideDurationMode::class,
            'size' => 'integer',
            'position' => 'integer',
            'duration' => 'integer',
        ];
    }
}
