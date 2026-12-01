<?php

use App\Enums\SlideType;
use App\Models\Slide;
use App\Models\Slideshow;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Slideshow $slideshow;

    /**
     * Whether the page is a step of the creation wizard rather than a settings page.
     */
    #[Url]
    public bool $wizard = false;

    /**
     * The files being added; they are stored as slides as soon as they are uploaded.
     *
     * @var array<int, TemporaryUploadedFile>
     */
    public array $uploads = [];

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
     * Store the uploaded images and videos at the end of the slideshow. Each
     * file is checked on its own, so one wrong file does not stop the others.
     */
    public function updatedUploads(): void
    {
        $this->authorize('update', $this->slideshow);

        $added = 0;

        foreach ($this->uploads as $upload) {
            $type = $this->typeOf($upload);
            $error = $this->errorFor($upload, $type);

            if ($error !== null) {
                $this->addError('uploads', $error);

                continue;
            }

            $this->slideshow->slides()->create([
                'type' => $type,
                'path' => $upload->store($this->slideshow->storageDirectory(), config('slideshows.disk')),
                'original_name' => $upload->getClientOriginalName(),
                'mime_type' => $type === SlideType::Video ? 'video/'.$upload->guessExtension() : $upload->getMimeType(),
                'size' => $upload->getSize(),
            ]);

            $added++;
        }

        $this->uploads = [];
        unset($this->slides);

        if ($added > 0) {
            Flux::toast(text: trans_choice('ui.slideshows.media.uploaded', $added), variant: 'success');
        }
    }

    public function deleteSlide(int $slideId): void
    {
        $this->authorize('update', $this->slideshow);

        $slide = $this->slideshow->slides()->findOrFail($slideId);
        $slide->delete();

        unset($this->slides);

        Flux::modal("delete-slide-{$slideId}")->close();
        Flux::toast(text: __('ui.slideshows.media.deleted', ['name' => $slide->original_name]));
    }

    public function render(): View
    {
        return $this->view()->title(__('ui.slideshows.settings.heading', ['name' => $this->slideshow->name]));
    }

    /**
     * Get whether the file is an accepted image or video, from its content, or null when it is neither.
     */
    private function typeOf(TemporaryUploadedFile $upload): ?SlideType
    {
        foreach (SlideType::cases() as $type) {
            $extensions = config('slideshows.'.$type->value.'_mimes');

            if (Validator::make(['file' => $upload], ['file' => ['mimes:'.implode(',', $extensions)]])->passes()) {
                return $type;
            }
        }

        return null;
    }

    /**
     * Get why the file cannot be added, naming it, or null when it can.
     */
    private function errorFor(TemporaryUploadedFile $upload, ?SlideType $type): ?string
    {
        $name = $upload->getClientOriginalName();

        if ($type === null) {
            return __('ui.slideshows.media.invalid_type', ['name' => $name]);
        }

        $maxKilobytes = $type === SlideType::Image ? config('slideshows.max_image_size') : config('slideshows.max_video_size');

        if ($upload->getSize() > $maxKilobytes * 1024) {
            return __('ui.slideshows.media.too_large', ['name' => $name, 'size' => $maxKilobytes / 1024]);
        }

        return null;
    }
};
?>

<x-dynamic-component
    :component="$wizard ? 'slideshow-wizard' : 'slideshow-settings'"
    :slideshow="$slideshow"
    section="media"
>
    <section class="flex flex-col gap-6">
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

        <div class="flex max-w-lg flex-col gap-2">
            <flux:input
                type="file"
                wire:model="uploads"
                multiple
                :aria-label="__('ui.slideshows.media.upload')"
                accept="{{ collect([...config('slideshows.image_mimes'), ...config('slideshows.video_mimes')])->map(fn ($extension) => '.'.$extension)->implode(',') }}"
            />

            <flux:text size="sm" wire:loading wire:target="uploads">{{ __('ui.slideshows.media.upload') }}…</flux:text>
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

        @if ($this->slides->isEmpty())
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
                        <flux:table.row wire:key="slide-{{ $slide->id }}">
                            <flux:table.cell>
                                <x-slide-preview :slide="$slide" />
                            </flux:table.cell>
                            <flux:table.cell variant="strong">{{ $slide->original_name }}</flux:table.cell>
                            <flux:table.cell>{{ $slide->formattedSize() }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:modal.trigger name="delete-slide-{{ $slide->id }}">
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="trash"
                                    >{{ __('ui.slideshows.media.delete') }}</flux:button>
                                </flux:modal.trigger>

                                <x-modal
                                    name="delete-slide-{{ $slide->id }}"
                                    :heading="__('ui.slideshows.media.delete_confirm.heading', ['name' => $slide->original_name])"
                                    :description="__('ui.slideshows.media.delete_confirm.text')"
                                >
                                    <x-slot:actions>
                                        <flux:button variant="danger" wire:click="deleteSlide({{ $slide->id }})">
                                            {{ __('ui.slideshows.media.delete') }}
                                        </flux:button>
                                    </x-slot:actions>
                                </x-modal>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif

        @if ($wizard)
            <div class="flex flex-wrap gap-2">
                <flux:button
                    icon="arrow-left"
                    :href="route('slideshows.settings', [$slideshow, 'wizard' => 1])"
                    wire:navigate
                >
                    {{ __('ui.slideshows.wizard.back') }}
                </flux:button>
                <flux:button
                    variant="primary"
                    icon:trailing="arrow-right"
                    :href="route('slideshows.settings.order', [$slideshow, 'wizard' => 1])"
                    wire:navigate
                >
                    {{ __('ui.slideshows.wizard.next') }}
                </flux:button>
            </div>
        @endif
    </section>
</x-dynamic-component>
