<?php

namespace Database\Factories;

use App\Enums\SlideshowTransition;
use App\Enums\SlideshowVisibility;
use App\Models\Slideshow;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Slideshow>
 */
class SlideshowFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => Str::ucfirst(fake()->words(3, true)),
            'description' => null,
            'visibility' => SlideshowVisibility::Private,
            'image_duration' => 10,
            'video_duration' => null,
            'transition' => SlideshowTransition::Fade,
            'shuffle' => false,
        ];
    }

    /**
     * Indicate that the slides play in a random order.
     */
    public function shuffled(): static
    {
        return $this->state(fn (): array => ['shuffle' => true]);
    }

    /**
     * Indicate that anyone with the link can play the slideshow.
     */
    public function link(): static
    {
        return $this->state(fn (): array => ['visibility' => SlideshowVisibility::Link]);
    }

    /**
     * Indicate that the slideshow is public: anyone can play it, and it is listed.
     */
    public function public(): static
    {
        return $this->state(fn (): array => ['visibility' => SlideshowVisibility::Public]);
    }
}
