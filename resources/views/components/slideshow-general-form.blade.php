@props(['submit', 'workspace'])

{{-- The general information form of a slideshow, warning before leaving it with unsaved changes. --}}
<form
    wire:submit="{{ $submit }}"
    x-data="unsavedChanges(@js(__('ui.slideshows.edit.unsaved')))"
    x-on:input="edited()"
    x-on:change="edited()"
    x-on:submit="saved()"
    class="flex flex-col gap-8"
>
    <x-slideshow-general-fields :workspace="$workspace" />

    <div class="flex gap-2">
        <flux:button type="submit" variant="primary">{{ __('ui.slideshows.edit.save') }}</flux:button>
    </div>
</form>
