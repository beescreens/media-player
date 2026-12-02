@props(['slideshow' => null, 'workspace' => null, 'section'])

@php
    $workspace ??= $slideshow->workspace;
    $sections = [
        'general' => ['icon' => 'cog-6-tooth', 'route' => 'slideshows.settings'],
        'media' => ['icon' => 'photo', 'route' => 'slideshows.settings.media'],
        'order' => ['icon' => 'queue-list', 'route' => 'slideshows.settings.order'],
    ];
@endphp

{{--
    The settings of a slideshow, laid out like the settings of a workspace. Without a slideshow, it frames
    the creation of one: only its general information can be filled until it is created.
--}}
<div class="flex flex-col gap-8">
    <x-workspace-admin-notice :workspace="$workspace" />

    <div class="flex flex-col gap-1">
        {{-- The settings open on the general section, so only the other sections add a level to the trail. --}}
        <x-workspace-breadcrumbs :workspace="$workspace" class="mb-4">
            @if ($slideshow === null)
                <flux:breadcrumbs.item>{{ __('ui.slideshows.new') }}</flux:breadcrumbs.item>
            @else
                <flux:breadcrumbs.item :href="route('slideshows.show', $slideshow)" wire:navigate>
                    {{ $slideshow->name }}
                </flux:breadcrumbs.item>

                @if ($section === 'general')
                    <flux:breadcrumbs.item>{{ __('ui.slideshows.settings.title') }}</flux:breadcrumbs.item>
                @else
                    <flux:breadcrumbs.item :href="route('slideshows.settings', $slideshow)" wire:navigate>
                        {{ __('ui.slideshows.settings.title') }}
                    </flux:breadcrumbs.item>
                    <flux:breadcrumbs.item>{{ __('ui.slideshows.settings.sections.'.$section) }}</flux:breadcrumbs.item>
                @endif
            @endif
        </x-workspace-breadcrumbs>

        <flux:heading size="xl" level="1">
            {{ $slideshow === null ? __('ui.slideshows.new') : __('ui.slideshows.settings.heading', ['name' => $slideshow->name]) }}
        </flux:heading>
    </div>

    <div class="flex flex-col gap-8 md:flex-row">
        <flux:navlist :aria-label="__('ui.slideshows.settings.title')" class="shrink-0 md:w-48">
            @foreach ($sections as $key => $item)
                @if ($slideshow === null && $key !== 'general')
                    {{-- Available once the slideshow exists: a disabled button, without Flux's hover colours. --}}
                    <flux:navlist.item
                        :icon="$item['icon']"
                        disabled
                        class="cursor-not-allowed opacity-50 hover:bg-transparent! hover:text-zinc-500! dark:hover:bg-transparent! dark:hover:text-white/80!"
                    >
                        {{ __('ui.slideshows.settings.sections.'.$key) }}
                    </flux:navlist.item>
                @else
                    <flux:navlist.item
                        :icon="$item['icon']"
                        :href="$slideshow === null ? null : route($item['route'], $slideshow)"
                        :current="$section === $key"
                        wire:navigate
                    >
                        {{ __('ui.slideshows.settings.sections.'.$key) }}
                    </flux:navlist.item>
                @endif
            @endforeach
        </flux:navlist>

        <div class="flex min-w-0 flex-1 flex-col gap-10">{{ $slot }}</div>
    </div>
</div>
