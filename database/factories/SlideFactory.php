<?php

namespace Database\Factories;

use App\Enums\SlideDurationMode;
use App\Enums\SlideType;
use App\Models\Slide;
use App\Models\Slideshow;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Image slides get a real, one-colour PNG file on the slideshows disk, so the
 * player can show them; video slides only get a placeholder file.
 *
 * @extends Factory<Slide>
 */
class SlideFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slideshow_id' => Slideshow::factory(),
            'type' => SlideType::Image,
            'path' => fn (array $attributes): string => 'slideshows/'.$attributes['slideshow_id'].'/'.Str::uuid7().'.png',
            'original_name' => fake()->word().'.png',
            'mime_type' => 'image/png',
            'size' => 0,
            'position' => fn (array $attributes): int => Slide::query()->where('slideshow_id', $attributes['slideshow_id'])->count(),
            'duration_mode' => SlideDurationMode::Default,
            'duration' => null,
        ];
    }

    /**
     * Write the slide's file, unless it already exists.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Slide $slide): void {
            $disk = Storage::disk(config('slideshows.disk'));

            if ($disk->exists($slide->path)) {
                return;
            }

            $contents = $slide->type === SlideType::Image ? self::png(fake()->hexColor()) : 'video';

            $disk->put($slide->path, $contents);
            $slide->forceFill(['size' => strlen($contents)])->saveQuietly();
        });
    }

    /**
     * Indicate that the slide is a video.
     */
    public function video(): static
    {
        return $this->state(fn (): array => [
            'type' => SlideType::Video,
            'path' => fn (array $attributes): string => 'slideshows/'.$attributes['slideshow_id'].'/'.Str::uuid7().'.mp4',
            'original_name' => fake()->word().'.mp4',
            'mime_type' => 'video/mp4',
        ]);
    }

    /**
     * Indicate that the slide is shown for its own number of seconds.
     */
    public function lasting(int $seconds): static
    {
        return $this->state(fn (): array => ['duration_mode' => SlideDurationMode::Custom, 'duration' => $seconds]);
    }

    /**
     * Build a one-pixel PNG of the given colour (e.g. "#3b82f6"), shown full screen by the player.
     */
    public static function png(string $hexColor): string
    {
        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', 1, 1, 8, 2, 0, 0, 0))
            .$chunk('IDAT', gzcompress("\x00".hex2bin(ltrim($hexColor, '#'))))
            .$chunk('IEND', '');
    }
}
