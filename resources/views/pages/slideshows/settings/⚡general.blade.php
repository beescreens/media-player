<?php

use App\Livewire\Forms\SlideshowForm;
use App\Models\Slideshow;
use Flux\Flux;
use Illuminate\View\View;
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

    public SlideshowForm $form;

    public function mount(): void
    {
        $this->authorize('update', $this->slideshow);

        $this->form->fillFrom($this->slideshow);
    }

    public function save(): void
    {
        $this->authorize('update', $this->slideshow);

        $this->slideshow->update($this->form->toAttributes());

        Flux::toast(text: __('ui.slideshows.general.saved'), variant: 'success');
    }

    /**
     * Save the general information, then go on to the media (in the wizard).
     */
    public function next(): void
    {
        $this->save();

        $this->redirectRoute('slideshows.settings.media', [$this->slideshow, 'wizard' => 1], navigate: true);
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
    section="general"
>
    <form wire:submit="{{ $wizard ? 'next' : 'save' }}" class="flex flex-col gap-8">
        <flux:heading size="lg" level="2">{{ __('ui.slideshows.general.heading') }}</flux:heading>

        <x-slideshow-general-fields />

        <div class="flex gap-2">
            @if ($wizard)
                <flux:button type="submit" variant="primary" icon:trailing="arrow-right">
                    {{ __('ui.slideshows.wizard.next') }}
                </flux:button>
            @else
                <flux:button type="submit" variant="primary">{{ __('ui.slideshows.general.save') }}</flux:button>
            @endif
        </div>
    </form>
</x-dynamic-component>
