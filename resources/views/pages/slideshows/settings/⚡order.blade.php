<?php

use App\Enums\SlideDurationMode;
use App\Enums\SlideType;
use App\Models\Slide;
use App\Models\Slideshow;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Slideshow $slideshow;

    /**
     * The IDs of the slides in their new order, saved with "Save".
     *
     * @var array<int, int>
     */
    public array $order = [];

    /**
     * The duration of each slide, keyed by its ID, saved with "Save".
     *
     * @var array<int, array{mode: string, seconds: int|string|null}>
     */
    public array $durations = [];

    public bool $hasUnsavedChanges = false;

    public function mount(): void
    {
        $this->authorize('update', $this->slideshow);

        $this->resetToSaved();
    }

    /**
     * Get the slides in their new order, with their new durations (not saved yet).
     *
     * @return Collection<int, Slide>
     */
    #[Computed]
    public function slides(): Collection
    {
        $slides = $this->slideshow->slides()->get()->keyBy('id');

        return new Collection(collect($this->order)
            ->filter(fn (int $id): bool => $slides->has($id))
            ->map(function (int $id) use ($slides): Slide {
                $slide = $slides[$id];
                $duration = $this->durations[$id] ?? null;

                if ($duration !== null && SlideDurationMode::tryFrom($duration['mode']) !== null) {
                    $slide->duration_mode = SlideDurationMode::from($duration['mode']);
                    $slide->duration = is_numeric($duration['seconds']) ? (int) $duration['seconds'] : null;
                }

                return $slide;
            })
            ->values()
            ->all());
    }

    /**
     * Move a slide to its new zero-based position.
     */
    public function sort(int $slideId, int $position): void
    {
        abort_unless(in_array($slideId, $this->order, true), 404);

        $ids = array_values(array_diff($this->order, [$slideId]));
        array_splice($ids, max(0, min($position, count($ids))), 0, [$slideId]);

        $this->order = $ids;
        $this->trackChanges();
    }

    /**
     * Start a custom duration from the slide's current one, and check the changed duration.
     */
    public function updatedDurations(mixed $value, string $key): void
    {
        [$slideId, $field] = explode('.', $key);
        $slide = $this->slideshow->slides()->findOrFail((int) $slideId);

        if ($field === 'mode' && $value === SlideDurationMode::Custom->value && blank($this->durations[$slide->id]['seconds'])) {
            $this->durations[$slide->id]['seconds'] = $this->slideshow->durationFor($slide) ?? config('slideshows.image_duration');
        }

        $this->trackChanges();
        $this->resetErrorBag(["durations.{$slide->id}.mode", "durations.{$slide->id}.seconds"]);
        $this->validate($this->rulesFor($slide));
    }

    /**
     * Save the order and the durations.
     */
    public function save(): void
    {
        $this->authorize('update', $this->slideshow);

        $slides = $this->slideshow->slides()->get();

        $this->includeAddedSlides($slides);
        $this->validate($slides->flatMap(fn (Slide $slide): array => $this->rulesFor($slide))->all());

        DB::transaction(function () use ($slides): void {
            foreach ($slides as $slide) {
                $mode = SlideDurationMode::from($this->durations[$slide->id]['mode']);

                $slide->update([
                    'position' => array_search($slide->id, $this->order, true),
                    'duration_mode' => $mode,
                    'duration' => $mode === SlideDurationMode::Custom ? (int) $this->durations[$slide->id]['seconds'] : null,
                ]);
            }
        });

        $this->resetToSaved();

        Flux::toast(text: __('ui.slideshows.settings.saved'), variant: 'success');
    }

    public function render(): View
    {
        return $this->view()->title(__('ui.slideshows.settings.heading', ['name' => $this->slideshow->name]));
    }

    /**
     * Get the rules of a slide's duration: only videos can play whole.
     *
     * @return array<string, array<int, mixed>>
     */
    private function rulesFor(Slide $slide): array
    {
        $modes = $slide->type === SlideType::Video
            ? SlideDurationMode::cases()
            : [SlideDurationMode::Default, SlideDurationMode::Custom];

        return [
            "durations.{$slide->id}.mode" => ['required', Rule::enum(SlideDurationMode::class)->only($modes)],
            "durations.{$slide->id}.seconds" => [
                Rule::requiredIf(($this->durations[$slide->id]['mode'] ?? null) === SlideDurationMode::Custom->value),
                'nullable',
                'integer',
                'min:1',
                'max:'.config('slideshows.max_duration'),
            ],
        ];
    }

    /**
     * Put the slides added since the page was opened (e.g. in another tab) at the end, with their saved durations.
     *
     * @param  Collection<int, Slide>  $slides
     */
    private function includeAddedSlides(Collection $slides): void
    {
        foreach ($slides->whereNotIn('id', $this->order) as $slide) {
            $this->order[] = $slide->id;
            $this->durations[$slide->id] = $this->savedDuration($slide);
        }
    }

    /**
     * @return array{mode: string, seconds: ?int}
     */
    private function savedDuration(Slide $slide): array
    {
        return ['mode' => $slide->duration_mode->value, 'seconds' => $slide->duration];
    }

    private function resetToSaved(): void
    {
        $slides = $this->slideshow->slides()->get();

        $this->order = $slides->modelKeys();
        $this->durations = $slides
            ->mapWithKeys(fn (Slide $slide): array => [$slide->id => $this->savedDuration($slide)])
            ->all();
        $this->hasUnsavedChanges = false;

        unset($this->slides);
    }

    /**
     * Compare the order and the durations with the saved ones.
     */
    private function trackChanges(): void
    {
        $slides = $this->slideshow->slides()->get();

        $this->hasUnsavedChanges = $this->order !== $slides->modelKeys()
            || $slides->contains(fn (Slide $slide): bool => $this->durations[$slide->id]['mode'] !== $slide->duration_mode->value
                || ($this->durations[$slide->id]['mode'] === SlideDurationMode::Custom->value && (int) $this->durations[$slide->id]['seconds'] !== $slide->duration));

        unset($this->slides);
    }
};
?>

<x-slideshow-settings :slideshow="$slideshow" section="order">
    <section x-data="unsavedChanges(@js(__('ui.slideshows.settings.unsaved')))" class="flex flex-col gap-6">
        <div class="flex flex-col gap-1">
            <flux:heading size="lg" level="2">{{ __('ui.slideshows.order.heading') }}</flux:heading>
            <flux:text>{{ __('ui.slideshows.order.description') }}</flux:text>
        </div>

        @if ($slideshow->shuffle)
            <flux:callout icon="arrows-right-left" :heading="__('ui.slideshows.order.shuffled')" />
        @endif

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

                        @php($mode = $durations[$slide->id]['mode'] ?? null)
                        @php($shownSeconds = $mode === SlideDurationMode::Default->value ? $defaultDuration : null)

                        {{--
                            The duration controls keep their widths: when the row is too narrow, they move below the
                            slide's name together, and only wrap onto two lines when even that is too narrow. Flux's
                            select and input group always fill their parent, so the widths are on wrappers around them.
                            The duration is always shown, like on the general settings: editable for a custom
                            duration, greyed out otherwise with the default duration, or "—" for a whole video.
                        --}}
                        <div class="flex max-w-full shrink-0 flex-wrap items-center gap-2">
                            <div class="w-40">
                                <flux:select
                                    size="sm"
                                    wire:model.live="durations.{{ $slide->id }}.mode"
                                    :aria-label="__('ui.slideshows.order.duration_mode', ['name' => $slide->original_name])"
                                >
                                    <flux:select.option :value="SlideDurationMode::Default->value">
                                        {{ __('ui.slideshows.order.default') }}
                                    </flux:select.option>
                                    @if ($slide->type === SlideType::Video)
                                        <flux:select.option :value="SlideDurationMode::Full->value">
                                            {{ __('ui.slideshows.order.full') }}
                                        </flux:select.option>
                                    @endif
                                    <flux:select.option :value="SlideDurationMode::Custom->value">
                                        {{ __('ui.slideshows.order.custom') }}
                                    </flux:select.option>
                                </flux:select>
                            </div>

                            <div class="w-48">
                                <flux:input.group>
                                    @if ($mode === SlideDurationMode::Custom->value)
                                        <flux:input
                                            type="number"
                                            size="sm"
                                            wire:model.live.blur="durations.{{ $slide->id }}.seconds"
                                            :aria-label="__('ui.slideshows.order.duration', ['name' => $slide->original_name])"
                                            min="1"
                                            :max="config('slideshows.max_duration')"
                                        />
                                    @else
                                        <flux:input
                                            type="text"
                                            size="sm"
                                            :value="$shownSeconds"
                                            placeholder="—"
                                            :aria-label="__('ui.slideshows.order.duration', ['name' => $slide->original_name])"
                                            disabled
                                        />
                                    @endif
                                    <flux:input.group.suffix size="sm">
                                        {{ __('ui.slideshows.general.seconds') }}
                                    </flux:input.group.suffix>
                                </flux:input.group>
                            </div>
                        </div>

                        @error("durations.{$slide->id}.*")
                            <flux:text
                                size="sm"
                                class="w-full text-red-600 dark:text-red-400"
                            >{{ $message }}</flux:text>
                        @enderror
                    </li>
                @endforeach
            </ol>

            @php($total = $slideshow->setRelation('slides', $this->slides)->totalDuration())

            <flux:text>
                {{ __('ui.slideshows.order.total', ['duration' => Slideshow::formatDuration($total['seconds'])]) }}
                @if ($total['full_videos'] > 0)
                    {{ trans_choice('ui.slideshows.full_videos', $total['full_videos']) }}
                @endif
            </flux:text>
        @endif

        <div class="flex gap-2">
            <flux:button variant="primary" wire:click="save">{{ __('ui.slideshows.settings.save') }}</flux:button>
        </div>
    </section>
</x-slideshow-settings>
