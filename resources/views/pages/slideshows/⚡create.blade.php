<?php

use App\Livewire\Forms\SlideshowForm;
use App\Models\Slideshow;
use App\Models\Workspace;
use Flux\Flux;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    public Workspace $workspace;

    public SlideshowForm $form;

    /**
     * Whether the last attempt failed, so leaving the page warns that nothing is saved.
     */
    public bool $hasUnsavedChanges = false;

    public function mount(): void
    {
        $this->authorize('create', [Slideshow::class, $this->workspace]);

        $this->form->useDefaults();
    }

    /**
     * Create the slideshow with its general information, then go on to its media.
     */
    public function save(): void
    {
        $this->authorize('create', [Slideshow::class, $this->workspace]);

        try {
            $attributes = $this->form->toAttributes();
        } catch (ValidationException $exception) {
            $this->hasUnsavedChanges = true;

            throw $exception;
        }

        $slideshow = $this->workspace->slideshows()->create($attributes);
        $this->hasUnsavedChanges = false;

        Flux::toast(text: __('ui.slideshows.general.created', ['name' => $slideshow->name]), variant: 'success');

        $this->redirectRoute('slideshows.settings.media', $slideshow, navigate: true);
    }

    public function render(): View
    {
        return $this->view()->title(__('ui.slideshows.new'));
    }
};
?>

<x-slideshow-settings :workspace="$workspace" section="general">
    <x-slideshow-general-form submit="save" />
</x-slideshow-settings>
