<?php

namespace App\Livewire\Forms;

use App\Enums\SlideshowTransition;
use App\Enums\SlideshowVisibility;
use App\Models\Slideshow;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * The general information of a slideshow, shared by its creation and its edition.
 */
class SlideshowForm extends Form
{
    public const string VIDEO_FULL = 'full';

    public const string VIDEO_FIXED = 'fixed';

    public string $name = '';

    public string $description = '';

    public string $visibility = SlideshowVisibility::Private->value;

    public int|string|null $imageDuration = null;

    public string $videoDurationMode = self::VIDEO_FULL;

    public int|string|null $videoDuration = null;

    public string $transition = SlideshowTransition::Fade->value;

    /**
     * Start a new slideshow with the configured default durations.
     */
    public function useDefaults(): void
    {
        $this->imageDuration = config('slideshows.image_duration');
        $this->videoDuration = config('slideshows.video_duration');
        $this->videoDurationMode = $this->videoDuration === null ? self::VIDEO_FULL : self::VIDEO_FIXED;
    }

    /**
     * Fill the form with the slideshow's current information.
     */
    public function fillFrom(Slideshow $slideshow): void
    {
        $this->name = $slideshow->name;
        $this->description = (string) $slideshow->description;
        $this->visibility = $slideshow->visibility->value;
        $this->imageDuration = $slideshow->image_duration;
        $this->videoDurationMode = $slideshow->video_duration === null ? self::VIDEO_FULL : self::VIDEO_FIXED;
        $this->videoDuration = $slideshow->video_duration;
        $this->transition = $slideshow->transition->value;
    }

    /**
     * Validate the form and get the slideshow's attributes.
     *
     * @return array{name: string, description: ?string, visibility: string, image_duration: int, video_duration: ?int, transition: string}
     */
    public function toAttributes(): array
    {
        $this->validate();

        return [
            'name' => $this->name,
            'description' => trim($this->description) === '' ? null : trim($this->description),
            'visibility' => $this->visibility,
            'image_duration' => (int) $this->imageDuration,
            'video_duration' => $this->videoDurationMode === self::VIDEO_FIXED ? (int) $this->videoDuration : null,
            'transition' => $this->transition,
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $duration = ['integer', 'min:1', 'max:'.config('slideshows.max_duration')];

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', Rule::enum(SlideshowVisibility::class)],
            'imageDuration' => ['required', ...$duration],
            'videoDurationMode' => ['required', Rule::in([self::VIDEO_FULL, self::VIDEO_FIXED])],
            'videoDuration' => [Rule::requiredIf($this->videoDurationMode === self::VIDEO_FIXED), 'nullable', ...$duration],
            'transition' => ['required', Rule::enum(SlideshowTransition::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('ui.slideshows.general.name'),
            'description' => __('ui.slideshows.general.description'),
            'visibility' => __('ui.slideshows.visibility.label'),
            'imageDuration' => __('ui.slideshows.general.image_duration'),
            'videoDuration' => __('ui.slideshows.general.video_duration'),
            'transition' => __('ui.slideshows.transition.label'),
        ];
    }
}
