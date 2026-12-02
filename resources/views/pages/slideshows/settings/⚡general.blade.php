<?php

use App\Livewire\Forms\SlideshowForm;
use App\Models\Slideshow;
use Flux\Flux;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    public Slideshow $slideshow;

    public SlideshowForm $form;

    /**
     * Whether the last save failed, so leaving the page warns that the changes are not saved.
     */
    public bool $hasUnsavedChanges = false;

    public function mount(): void
    {
        $this->authorize('update', $this->slideshow);

        $this->form->fillFrom($this->slideshow);
    }

    public function save(): void
    {
        $this->authorize('update', $this->slideshow);

        try {
            $attributes = $this->form->toAttributes();
        } catch (ValidationException $exception) {
            $this->hasUnsavedChanges = true;

            throw $exception;
        }

        $this->slideshow->update($attributes);
        $this->hasUnsavedChanges = false;

        Flux::toast(text: __('ui.slideshows.settings.saved'), variant: 'success');
    }

    public function render(): View
    {
        return $this->view()->title(__('ui.slideshows.settings.heading', ['name' => $this->slideshow->name]));
    }
};
?>

<x-slideshow-settings :slideshow="$slideshow" section="general">
    <x-slideshow-general-form submit="save" />
</x-slideshow-settings>
