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
    /**
     * The workspace that was current when the page was opened, even if another tab switches since.
     */
    public Workspace $workspace;

    public SlideshowForm $form;

    /**
     * Whether the last attempt failed, so leaving the page warns that nothing is saved.
     */
    public bool $hasUnsavedChanges = false;

    public function mount(): void
    {
        $this->workspace = auth()->user()->currentWorkspace();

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
            $attributes = $this->form->toAttributes($this->workspace);
        } catch (ValidationException $exception) {
            $this->hasUnsavedChanges = true;

            throw $exception;
        }

        $slideshow = $this->workspace->slideshows()->create($attributes);
        $this->hasUnsavedChanges = false;

        Flux::toast(text: __('ui.slideshows.general.created', ['name' => $slideshow->name]), variant: 'success');

        $this->redirectRoute('slideshows.edit.media', $slideshow, navigate: true);
    }

    public function render(): View
    {
        return $this->view()->title(__('ui.slideshows.new'));
    }
};
?>

<x-slideshow-edit :workspace="$workspace" section="general">
    <x-slideshow-general-form :workspace="$workspace" submit="save" />
</x-slideshow-edit>
