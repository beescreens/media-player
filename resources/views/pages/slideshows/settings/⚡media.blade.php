<?php

use App\Enums\SlideType;
use App\Models\Slide;
use App\Models\Slideshow;
use App\Support\SlideshowUploads;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Slideshow $slideshow;

    /**
     * The uploaded files that become slides, at the end of the slideshow, when saving.
     *
     * @var array<int, array{id: string, name: string, size: int, type: string, mime_type: string}>
     */
    public array $pending = [];

    /**
     * The IDs of the slides deleted when saving.
     *
     * @var array<int, int>
     */
    public array $deletions = [];

    public bool $hasUnsavedChanges = false;

    public function mount(): void
    {
        $this->authorize('update', $this->slideshow);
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
     * Check a file the browser finished uploading in pieces, and keep it until
     * saving; a refused file is deleted. Each file is checked on its own, so
     * one wrong file does not stop the others.
     *
     * Replace with Livewire's chunked uploads once released (see App\Support\SlideshowUploads).
     */
    public function addUpload(string $upload, string $name): void
    {
        $this->authorize('update', $this->slideshow);

        abort_unless(Str::isUuid($upload), 404);

        $disk = SlideshowUploads::disk();
        $path = SlideshowUploads::path($this->slideshow, $upload);

        abort_unless($disk->exists($path), 404);

        $file = new File($disk->path($path));
        $error = SlideshowUploads::errorFor($file, $name);

        if ($error !== null) {
            $disk->delete($path);
            $this->addError('uploads', $error);
            $this->trackChanges();

            return;
        }

        $type = SlideshowUploads::typeOf($file);

        $this->pending[] = [
            'id' => $upload,
            'name' => $name,
            'size' => $file->getSize(),
            'type' => $type->value,
            'mime_type' => $type === SlideType::Video ? 'video/'.$file->guessExtension() : $file->getMimeType(),
        ];

        $this->trackChanges();
    }

    public function removePending(int $index): void
    {
        $this->authorize('update', $this->slideshow);

        if (isset($this->pending[$index])) {
            SlideshowUploads::disk()->delete(SlideshowUploads::path($this->slideshow, $this->pending[$index]['id']));
        }

        unset($this->pending[$index]);
        $this->pending = array_values($this->pending);

        $this->trackChanges();
    }

    /**
     * Mark a slide to be deleted when saving, or keep it again.
     */
    public function toggleDeletion(int $slideId): void
    {
        abort_unless(in_array($slideId, $this->slides->modelKeys(), true), 404);

        $this->deletions = in_array($slideId, $this->deletions, true)
            ? array_values(array_diff($this->deletions, [$slideId]))
            : [...$this->deletions, $slideId];

        $this->trackChanges();
    }

    /**
     * Add the pending files as slides and delete the marked ones.
     */
    public function save(): void
    {
        $this->authorize('update', $this->slideshow);

        $disk = SlideshowUploads::disk();

        DB::transaction(function () use ($disk): void {
            $this->slideshow->slides()->whereKey($this->deletions)->get()->each->delete();

            foreach ($this->pending as $upload) {
                $source = SlideshowUploads::path($this->slideshow, $upload['id']);
                $extension = (new File($disk->path($source)))->guessExtension();
                $destination = $this->slideshow->storageDirectory().'/'.$upload['id'].'.'.$extension;

                $disk->move($source, $destination);

                $this->slideshow->slides()->create([
                    'type' => $upload['type'],
                    'path' => $destination,
                    'original_name' => $upload['name'],
                    'mime_type' => $upload['mime_type'],
                    'size' => $upload['size'],
                ]);
            }
        });

        $this->reset('pending', 'deletions');
        $this->trackChanges();
        unset($this->slides);

        Flux::toast(text: __('ui.slideshows.settings.saved'), variant: 'success');
    }

    public function render(): View
    {
        return $this->view()->title(__('ui.slideshows.settings.heading', ['name' => $this->slideshow->name]));
    }

    private function trackChanges(): void
    {
        $this->hasUnsavedChanges = $this->pending !== [] || $this->deletions !== [];
    }
};
?>

<x-slideshow-settings :slideshow="$slideshow" section="media">
    <section x-data="unsavedChanges(@js(__('ui.slideshows.settings.unsaved')))" class="flex flex-col gap-6">
        <div class="flex flex-col gap-1">
            <flux:heading size="lg" level="2">{{ __('ui.slideshows.media.heading') }}</flux:heading>
            <flux:text>
                {{
                    __('ui.slideshows.media.description', [
                        'image_types' => Str::upper(implode(', ', config('slideshows.image_mimes'))),
                        'image_size' => config('slideshows.max_image_size') / 1024,
                        'video_types' => Str::upper(implode(', ', config('slideshows.video_mimes'))),
                        'video_size' => config('slideshows.max_video_size') / 1024,
                    ])
                }}
            </flux:text>
        </div>

        {{-- Replace with Livewire's chunked uploads once released (see App\Support\SlideshowUploads). --}}
        <div
            x-data="chunkedUploads({
                url: @js(route('slideshows.uploads.store', [$slideshow, '__UPLOAD__'])),
                chunkSize: @js(config('slideshows.upload_chunk_size')),
                messages: {
                    progress: @js(__('ui.slideshows.media.upload_progress')),
                    amount: @js(__('ui.slideshows.media.upload_amount')),
                    sending: @js(__('ui.slideshows.media.upload_sending')),
                    failed: @js(__('ui.slideshows.media.upload_failed')),
                },
            })"
            class="flex max-w-lg flex-col gap-3"
        >
            <flux:input
                type="file"
                multiple
                x-on:change="choose($event)"
                :aria-label="__('ui.slideshows.media.upload')"
                accept="{{ collect([...config('slideshows.image_mimes'), ...config('slideshows.video_mimes')])->map(fn ($extension) => '.'.$extension)->implode(',') }}"
            />

            {{-- The files being sent, as one bar like Flux's "progress with label" example. --}}
            <div x-show="uploading" x-cloak aria-live="polite">
                <flux:field>
                    <flux:label class="w-full">
                        <span x-text="label"></span>

                        <x-slot name="trailing">
                            <span x-text="amount + ' · ' + percentage" class="tabular-nums"></span>
                        </x-slot>
                    </flux:label>

                    <flux:progress x-bind:value="progress" x-bind:aria-label="label" />

                    {{-- The margin keeps the button's hover background away from the bar. --}}
                    <div class="mt-1 flex items-center justify-between gap-3">
                        <flux:description class="min-w-0">
                            <span x-text="description" class="block truncate"></span>
                        </flux:description>

                        <flux:button size="sm" variant="ghost" icon="x-mark" x-on:click="cancel()">
                            {{ __('ui.slideshows.media.upload_cancel') }}
                        </flux:button>
                    </div>
                </flux:field>
            </div>

            <ul x-show="failures.length > 0" x-cloak class="flex flex-col gap-1">
                <template x-for="failure in failures" :key="failure.id">
                    <li class="flex items-start justify-between gap-2 text-sm text-red-600 dark:text-red-400">
                        <span x-text="failure.message"></span>

                        <button
                            type="button"
                            x-on:click="dismiss(failure)"
                            class="text-zinc-500 hover:text-zinc-800 dark:hover:text-white"
                            aria-label="{{ __('ui.slideshows.media.dismiss') }}"
                        >
                            <flux:icon.x-mark variant="micro" />
                        </button>
                    </li>
                </template>
            </ul>
        </div>

        @if ($errors->has('uploads'))
            <flux:callout variant="danger" icon="exclamation-triangle">
                <flux:callout.text>
                    <ul class="list-inside list-disc">
                        @foreach ($errors->get('uploads') as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </flux:callout.text>
            </flux:callout>
        @endif

        @if ($this->slides->isEmpty() && $pending === [])
            <flux:text>{{ __('ui.slideshows.media.empty') }}</flux:text>
        @else
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('ui.slideshows.media.table.columns.preview') }}</flux:table.column>
                    <flux:table.column>{{ __('ui.slideshows.media.table.columns.name') }}</flux:table.column>
                    <flux:table.column>{{ __('ui.slideshows.media.table.columns.size') }}</flux:table.column>
                    <flux:table.column>{{ __('ui.slideshows.media.table.columns.actions') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($this->slides as $slide)
                        @php($deleted = in_array($slide->id, $deletions, true))

                        <flux:table.row wire:key="slide-{{ $slide->id }}" @class(['opacity-50' => $deleted])>
                            <flux:table.cell>
                                <x-slide-preview :slide="$slide" />
                            </flux:table.cell>
                            <flux:table.cell variant="strong">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span @class(['line-through' => $deleted])>{{ $slide->original_name }}</span>
                                    @if ($deleted)
                                        <flux:badge
                                            size="sm"
                                            color="red"
                                        >{{ __('ui.slideshows.media.deleted_on_save') }}</flux:badge>
                                    @endif
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $slide->formattedSize() }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    :icon="$deleted ? 'arrow-uturn-left' : 'trash'"
                                    wire:click="toggleDeletion({{ $slide->id }})"
                                >
                                    {{ $deleted ? __('ui.slideshows.media.undo') : __('ui.slideshows.media.delete') }}
                                </flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach

                    @foreach ($pending as $index => $upload)
                        <flux:table.row wire:key="pending-{{ $upload['id'] }}">
                            <flux:table.cell>
                                @php($previewUrl = route('slideshows.uploads.show', [$slideshow, $upload['id']]))

                                @if ($upload['type'] === SlideType::Image->value)
                                    <img
                                        src="{{ $previewUrl }}"
                                        alt=""
                                        class="h-12 w-20 rounded-md bg-zinc-100 object-cover dark:bg-zinc-700"
                                    />
                                @else
                                    <video
                                        src="{{ $previewUrl }}#t=0.1"
                                        preload="metadata"
                                        muted
                                        class="h-12 w-20 rounded-md bg-zinc-100 object-cover dark:bg-zinc-700"
                                    ></video>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell variant="strong">
                                <div class="flex flex-wrap items-center gap-2">
                                    {{ $upload['name'] }}
                                    <flux:badge
                                        size="sm"
                                        color="blue"
                                    >{{ __('ui.slideshows.media.added_on_save') }}</flux:badge>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>{{ Slide::formatSize($upload['size']) }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="x-mark"
                                    wire:click="removePending({{ $index }})"
                                >
                                    {{ __('ui.slideshows.media.remove') }}
                                </flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif

        <div class="flex gap-2">
            <flux:button variant="primary" wire:click="save">{{ __('ui.slideshows.settings.save') }}</flux:button>
        </div>
    </section>
</x-slideshow-settings>
