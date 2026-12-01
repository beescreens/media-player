<?php

use App\Livewire\Forms\SlideshowForm;
use App\Models\Slideshow;
use App\Models\Workspace;
use Flux\Flux;
use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    public Workspace $workspace;

    public SlideshowForm $form;

    public function mount(): void
    {
        $this->authorize('create', [Slideshow::class, $this->workspace]);

        $this->form->useDefaults();
    }

    /**
     * Create the slideshow with its general information, then go on to its media.
     */
    public function create(): void
    {
        $this->authorize('create', [Slideshow::class, $this->workspace]);

        $slideshow = $this->workspace->slideshows()->create($this->form->toAttributes());

        Flux::toast(text: __('ui.slideshows.general.created', ['name' => $slideshow->name]), variant: 'success');

        $this->redirectRoute('slideshows.settings.media', [$slideshow, 'wizard' => 1], navigate: true);
    }

    public function render(): View
    {
        return $this->view()->title(__('ui.slideshows.new'));
    }
};
?>

<x-slideshow-wizard :workspace="$workspace" section="general">
    <form wire:submit="create" class="flex flex-col gap-8">
        <flux:heading size="lg" level="2">{{ __('ui.slideshows.general.heading') }}</flux:heading>

        <x-slideshow-general-fields />

        <div class="flex gap-2">
            <flux:button type="submit" variant="primary" icon:trailing="arrow-right">
                {{ __('ui.slideshows.wizard.next') }}
            </flux:button>
        </div>
    </form>
</x-slideshow-wizard>
