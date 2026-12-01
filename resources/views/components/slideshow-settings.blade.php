@props(['slideshow', 'section'])

@php
    $workspace = $slideshow->workspace;
    $sections = [
        'general' => ['icon' => 'cog-6-tooth', 'route' => 'slideshows.settings'],
        'media' => ['icon' => 'photo', 'route' => 'slideshows.settings.media'],
        'order' => ['icon' => 'queue-list', 'route' => 'slideshows.settings.order'],
    ];
@endphp

{{-- The settings of an existing slideshow, laid out like the settings of a workspace. --}}
<div class="flex flex-col gap-8">
    <x-workspace-admin-notice :workspace="$workspace" />

    <div class="flex flex-col gap-1">
        {{-- The settings open on the general section, so only the other sections add a level to the trail. --}}
        <x-workspace-breadcrumbs :workspace="$workspace" class="mb-4">
            <flux:breadcrumbs.item :href="route('slideshows.show', $slideshow)" wire:navigate>
                {{ $slideshow->name }}
            </flux:breadcrumbs.item>

            @if ($section === 'general')
                <flux:breadcrumbs.item>{{ __('ui.slideshows.settings.title') }}</flux:breadcrumbs.item>
            @else
                <flux:breadcrumbs.item :href="route('slideshows.settings', $slideshow)" wire:navigate>
                    {{ __('ui.slideshows.settings.title') }}
                </flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ __('ui.slideshows.wizard.steps.'.$section) }}</flux:breadcrumbs.item>
            @endif
        </x-workspace-breadcrumbs>

        <flux:heading size="xl" level="1">
            {{ __('ui.slideshows.settings.heading', ['name' => $slideshow->name]) }}
        </flux:heading>
    </div>

    <div class="flex flex-col gap-8 md:flex-row">
        <flux:navlist :aria-label="__('ui.slideshows.settings.title')" class="shrink-0 md:w-48">
            @foreach ($sections as $key => $item)
                <flux:navlist.item
                    :icon="$item['icon']"
                    :href="route($item['route'], $slideshow)"
                    :current="$section === $key"
                    wire:navigate
                >
                    {{ __('ui.slideshows.wizard.steps.'.$key) }}
                </flux:navlist.item>
            @endforeach
        </flux:navlist>

        <div class="flex min-w-0 flex-1 flex-col gap-10">{{ $slot }}</div>
    </div>
</div>
