<?php

namespace App\Livewire\Forms;

use App\Enums\SlideshowTransition;
use App\Enums\SlideshowVisibility;
use App\Models\Slideshow;
use App\Models\Workspace;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * The general information of a slideshow, shared by its creation and its edition.
 */
class SlideshowForm extends Form
{
    /**
     * The video duration offered when a slideshow plays videos whole, in seconds.
     */
    private const int SUGGESTED_VIDEO_DURATION = 30;

    public string $name = '';

    public string $description = '';

    public string $visibility = SlideshowVisibility::Private->value;

    public int|string|null $imageDuration = null;

    /**
     * Whether videos play whole by default, rather than for "videoDuration" seconds.
     */
    public bool $videoPlaysWhole = true;

    /**
     * Kept even when videos play whole, so unticking "Play videos in full" shows a duration to start from.
     */
    public int|string|null $videoDuration = null;

    public string $transition = SlideshowTransition::Fade->value;

    public bool $shuffle = false;

    /**
     * Start a new slideshow with the configured default durations.
     */
    public function useDefaults(): void
    {
        $this->imageDuration = config('slideshows.image_duration');
        $this->videoPlaysWhole = config('slideshows.video_duration') === null;
        $this->videoDuration = config('slideshows.video_duration') ?? self::SUGGESTED_VIDEO_DURATION;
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
        $this->videoPlaysWhole = $slideshow->video_duration === null;
        $this->videoDuration = $slideshow->video_duration ?? self::SUGGESTED_VIDEO_DURATION;
        $this->transition = $slideshow->transition->value;
        $this->shuffle = $slideshow->shuffle;
    }

    /**
     * Validate the form for a slideshow of the workspace, and get the slideshow's attributes.
     *
     * @return array{name: string, description: ?string, visibility: string, image_duration: int, video_duration: ?int, transition: string, shuffle: bool}
     */
    public function toAttributes(Workspace $workspace): array
    {
        $this->validate($this->rulesFor($workspace));

        return [
            'name' => $this->name,
            'description' => trim($this->description) === '' ? null : trim($this->description),
            'visibility' => $this->visibility,
            'image_duration' => (int) $this->imageDuration,
            'video_duration' => $this->videoPlaysWhole ? null : (int) $this->videoDuration,
            'transition' => $this->transition,
            'shuffle' => $this->shuffle,
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rulesFor(Workspace $workspace): array
    {
        $visibilities = array_filter(
            SlideshowVisibility::cases(),
            fn (SlideshowVisibility $visibility): bool => $visibility->isAvailableIn($workspace),
        );
        $duration = ['integer', 'min:1', 'max:'.config('slideshows.max_duration')];

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', Rule::enum(SlideshowVisibility::class)->only($visibilities)],
            'imageDuration' => ['required', ...$duration],
            'videoPlaysWhole' => ['boolean'],
            'videoDuration' => [Rule::requiredIf(! $this->videoPlaysWhole), 'nullable', ...$duration],
            'transition' => ['required', Rule::enum(SlideshowTransition::class)],
            'shuffle' => ['boolean'],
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
