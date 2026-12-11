<?php

namespace App\Models;

use App\Enums\SlideDurationMode;
use App\Enums\SlideshowTransition;
use App\Enums\SlideshowVisibility;
use App\Enums\SlideType;
use Carbon\CarbonInterval;
use Database\Factories\SlideshowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A sequence of images and videos of a workspace, each shown for a duration.
 *
 * Durations are in seconds. Videos play whole when their duration is null.
 * With `shuffle`, the player plays the slides in a new random order on every pass.
 * The ID is a random UUIDv4: it is the secret part of the links to share the slideshow.
 */
#[Fillable(['name', 'description', 'visibility', 'image_duration', 'video_duration', 'transition', 'shuffle'])]
class Slideshow extends Model
{
    /** @use HasFactory<SlideshowFactory> */
    use HasFactory, HasVersion4Uuids;

    protected static function booted(): void
    {
        static::deleting(function (Slideshow $slideshow): void {
            $disk = Storage::disk(config('slideshows.disk'));

            $disk->deleteDirectory($slideshow->storageDirectory());
            $disk->deleteDirectory(config('slideshows.upload_directory').'/'.$slideshow->getKey());
        });
    }

    /**
     * Store the name without leading, trailing or repeated whitespace.
     *
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => Str::squish($value));
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Get the slides in the order they are played.
     *
     * @return HasMany<Slide, $this>
     */
    public function slides(): HasMany
    {
        return $this->hasMany(Slide::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Keep the slideshows shown to the visitors of their workspace: the public ones with something to play.
     *
     * @param  Builder<Slideshow>  $query
     */
    #[Scope]
    protected function listedPublicly(Builder $query): void
    {
        $query->where('visibility', SlideshowVisibility::Public)->whereHas('slides');
    }

    /**
     * Keep the slideshows whose name or description contains the search; all of them when it is blank.
     *
     * @param  Builder<Slideshow>  $query
     */
    #[Scope]
    protected function matchingSearch(Builder $query, string $search): void
    {
        $search = trim($search);

        $query->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
            ->whereLike('name', "%{$search}%")
            ->orWhereLike('description', "%{$search}%")));
    }

    /**
     * Get the directory of the slideshow's files on the slideshows disk.
     */
    public function storageDirectory(): string
    {
        return 'slideshows/'.$this->getKey();
    }

    /**
     * Get how many seconds a slide is shown, or null when a video plays whole.
     */
    public function durationFor(Slide $slide): ?int
    {
        return match ($slide->duration_mode) {
            SlideDurationMode::Custom => $slide->duration,
            SlideDurationMode::Full => null,
            SlideDurationMode::Default => $slide->type === SlideType::Image ? $this->image_duration : $this->video_duration,
        };
    }

    /**
     * Get the total duration of the slides with a known duration, and how many
     * videos play whole (their length is only known by the browser).
     *
     * @return array{seconds: int, full_videos: int}
     */
    public function totalDuration(): array
    {
        $durations = $this->slides->map(fn (Slide $slide): ?int => $this->durationFor($slide));

        return [
            'seconds' => (int) $durations->sum(),
            'full_videos' => $durations->filter(fn (?int $duration): bool => $duration === null)->count(),
        ];
    }

    /**
     * Format a number of seconds for people, e.g. "1min 30s", in the current language.
     */
    public static function formatDuration(int $seconds): string
    {
        return CarbonInterval::seconds($seconds)->cascade()->forHumans(['short' => true]);
    }

    /**
     * Get the slides as the player needs them.
     *
     * @return array<int, array{id: int, type: string, url: string, duration: ?int}>
     */
    public function playerSlides(): array
    {
        return $this->slides
            ->map(fn (Slide $slide): array => [
                'id' => $slide->id,
                'type' => $slide->type->value,
                'url' => $slide->url(),
                'duration' => $this->durationFor($slide),
            ])
            ->all();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => SlideshowVisibility::class,
            'transition' => SlideshowTransition::class,
            'image_duration' => 'integer',
            'video_duration' => 'integer',
            'shuffle' => 'boolean',
        ];
    }
}
