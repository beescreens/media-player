<?php

use App\Enums\SlideDurationMode;
use App\Enums\SlideType;
use App\Models\Slide;
use App\Models\Slideshow;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    public Slideshow $slideshow;

    /**
     * Whether the page is a step of the creation wizard rather than a settings page.
     */
    #[Url]
    public bool $wizard = false;

    /**
     * The duration of each slide, keyed by its ID, saved as soon as it changes.
     *
     * @var array<int, array{mode: string, seconds: int|string|null}>
     */
    public array $durations = [];

    public function mount(): void
    {
        $this->authorize('update', $this->slideshow);

        foreach ($this->slides as $slide) {
            $this->durations[$slide->id] = ['mode' => $slide->duration_mode->value, 'seconds' => $slide->duration];
        }
    }

    /**
     * @return Collection<int, Slide>
     */
    #[Computed]
    public function slides(): Collection
    {
        return $this->slideshow->slides()->get();
    }

    /**
     * Move a slide to its new zero-based position, then number every slide again.
     */
    public function sort(int $slideId, int $position): void
    {
        $this->authorize('update', $this->slideshow);

        $ids = $this->slides->modelKeys();

        abort_unless(in_array($slideId, $ids, true), 404);

        $ids = array_values(array_diff($ids, [$slideId]));
        array_splice($ids, max(0, min($position, count($ids))), 0, [$slideId]);

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $index => $id) {
                $this->slideshow->slides()->whereKey($id)->update(['position' => $index]);
            }
        });

        unset($this->slides);
    }

    /**
     * Save a slide's duration when its mode or its number of seconds changes.
     */
    public function updatedDurations(mixed $value, string $key): void
    {
        $this->authorize('update', $this->slideshow);
        $this->resetErrorBag();

        [$slideId] = explode('.', $key);
        $slide = $this->slideshow->slides()->findOrFail((int) $slideId);
        $duration = $this->durations[$slide->id];

        $modes = $slide->type === SlideType::Video
            ? SlideDurationMode::cases()
            : [SlideDurationMode::Default, SlideDurationMode::Custom];

        if ($duration['mode'] === SlideDurationMode::Custom->value && blank($duration['seconds'])) {
            $duration['seconds'] = $this->slideshow->durationFor($slide) ?? config('slideshows.image_duration');
            $this->durations[$slide->id]['seconds'] = $duration['seconds'];
        }

        Validator::make($duration, [
            'mode' => ['required', Rule::in(array_map(fn (SlideDurationMode $mode): string => $mode->value, $modes))],
            'seconds' => [Rule::requiredIf($duration['mode'] === SlideDurationMode::Custom->value), 'nullable', 'integer', 'min:1', 'max:'.config('slideshows.max_duration')],
        ], attributes: ['seconds' => __('ui.slideshows.order.duration', ['name' => $slide->original_name])])->validate();

        $mode = SlideDurationMode::from($duration['mode']);

        $slide->update([
            'duration_mode' => $mode,
            'duration' => $mode === SlideDurationMode::Custom ? (int) $duration['seconds'] : null,
        ]);

        unset($this->slides);
    }

    /**
     * End the wizard on the slideshow's page.
     */
    public function finish(): void
    {
        $this->authorize('update', $this->slideshow);

        Flux::toast(text: __('ui.slideshows.wizard.finished', ['name' => $this->slideshow->name]), variant: 'success');

        $this->redirectRoute('slideshows.show', $this->slideshow, navigate: true);
    }

    public function render(): View
    {
        return $this->view()->title(__('ui.slideshows.settings.heading', ['name' => $this->slideshow->name]));
    }
};
?>

<x-dynamic-component
    :component="$wizard ? 'slideshow-wizard' : 'slideshow-settings'"
    :slideshow="$slideshow"
    section="order"
>
    <section class="flex flex-col gap-6">
        <div class="flex flex-col gap-1">
            <flux:heading size="lg" level="2">{{ __('ui.slideshows.order.heading') }}</flux:heading>
            <flux:text>{{ __('ui.slideshows.order.description') }}</flux:text>
        </div>

        @if ($this->slides->isEmpty())
            <flux:text>{{ __('ui.slideshows.order.empty') }}</flux:text>
        @else
            <ol wire:sort="sort" class="flex flex-col gap-2">
                @foreach ($this->slides as $slide)
                    @php($defaultDuration = $slide->type === SlideType::Image ? $slideshow->image_duration : $slideshow->video_duration)

                    <li
                        wire:key="slide-{{ $slide->id }}"
                        wire:sort:item="{{ $slide->id }}"
                        class="flex flex-wrap items-center gap-4 rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-800"
                    >
                        <div
                            wire:sort:handle
                            class="cursor-grab text-zinc-400"
                            title="{{ __('ui.slideshows.order.drag') }}"
                        >
                            <flux:icon.bars-3 />
                        </div>

                        <flux:text class="w-6 text-end tabular-nums">{{ $loop->iteration }}</flux:text>

                        <x-slide-preview :slide="$slide" />

                        <flux:text
                            variant="strong"
                            class="min-w-0 flex-1 truncate"
                        >{{ $slide->original_name }}</flux:text>

                        <div class="flex items-center gap-2">
                            <flux:select
                                size="sm"
                                wire:model.live="durations.{{ $slide->id }}.mode"
                                :aria-label="__('ui.slideshows.order.duration', ['name' => $slide->original_name])"
                                class="max-w-56"
                            >
                                <flux:select.option :value="SlideDurationMode::Default->value">
                                    {{ $defaultDuration === null ? __('ui.slideshows.order.default_full') : __('ui.slideshows.order.default', ['duration' => Slideshow::formatDuration($defaultDuration)]) }}
                                </flux:select.option>
                                @if ($slide->type === SlideType::Video)
                                    <flux:select.option :value="SlideDurationMode::Full->value">
                                        {{ __('ui.slideshows.order.full') }}</flux:select.option>
                                @endif
                                <flux:select.option :value="SlideDurationMode::Custom->value">
                                    {{ __('ui.slideshows.order.custom') }}</flux:select.option>
                            </flux:select>

                            @if (($durations[$slide->id]['mode'] ?? null) === SlideDurationMode::Custom->value)
                                <flux:input
                                    type="number"
                                    size="sm"
                                    wire:model.live.blur="durations.{{ $slide->id }}.seconds"
                                    :aria-label="__('ui.slideshows.order.duration', ['name' => $slide->original_name])"
                                    min="1"
                                    :max="config('slideshows.max_duration')"
                                    class="max-w-24"
                                />
                                <flux:text size="sm">{{ __('ui.slideshows.general.seconds') }}</flux:text>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>

            @error('seconds')
                <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
            @enderror

            @php($total = $slideshow->setRelation('slides', $this->slides)->totalDuration())

            <flux:text>
                {{ __('ui.slideshows.order.total', ['duration' => Slideshow::formatDuration($total['seconds'])]) }}
                @if ($total['full_videos'] > 0)
                    {{ trans_choice('ui.slideshows.full_videos', $total['full_videos']) }}
                @endif
            </flux:text>
        @endif

        @if ($wizard)
            <div class="flex flex-wrap gap-2">
                <flux:button
                    icon="arrow-left"
                    :href="route('slideshows.settings.media', [$slideshow, 'wizard' => 1])"
                    wire:navigate
                >
                    {{ __('ui.slideshows.wizard.back') }}
                </flux:button>
                <flux:button variant="primary" icon="check" wire:click="finish">
                    {{ __('ui.slideshows.wizard.finish') }}
                </flux:button>
            </div>
        @endif
    </section>
</x-dynamic-component>
