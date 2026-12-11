@props(['slideshows', 'search', 'empty'])

{{-- The slideshows of a workspace with their search, bound to the component's "search" property. --}}
<flux:input
    wire:model.live.debounce.300ms="search"
    icon="magnifying-glass"
    type="search"
    :placeholder="__('ui.slideshows.search')"
    :aria-label="__('ui.slideshows.search')"
    class="max-w-sm"
/>

@if ($slideshows->isEmpty())
    <flux:text>{{ trim($search) === '' ? $empty : __('ui.slideshows.no_results') }}</flux:text>
@else
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($slideshows as $slideshow)
            <x-slideshow-card
                wire:key="slideshow-{{ $slideshow->id }}"
                :slideshow="$slideshow"
                :href="route('slideshows.show', $slideshow)"
            />
        @endforeach
    </div>
@endif
