@props(['workspace' => null, 'slideshow' => null, 'section'])

@php
    $workspace ??= $slideshow->workspace;
    $steps = [
        'general' => $slideshow ? route('slideshows.settings', [$slideshow, 'wizard' => 1]) : route('slideshows.create', $workspace),
        'media' => $slideshow ? route('slideshows.settings.media', [$slideshow, 'wizard' => 1]) : null,
        'order' => $slideshow ? route('slideshows.settings.order', [$slideshow, 'wizard' => 1]) : null,
    ];
@endphp

{{--
    The three steps guiding the creation of a slideshow. They are its settings pages in "wizard" mode
    (?wizard=1), which keep this mode in their links; afterwards the settings use x-slideshow-settings.
--}}
<div class="flex flex-col gap-8">
    <x-workspace-admin-notice :workspace="$workspace" />

    <div class="flex flex-col gap-1">
        <x-workspace-breadcrumbs :workspace="$workspace" class="mb-4">
            @if ($slideshow)
                <flux:breadcrumbs.item :href="route('slideshows.show', $slideshow)" wire:navigate>
                    {{ $slideshow->name }}
                </flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ __('ui.slideshows.wizard.steps.'.$section) }}</flux:breadcrumbs.item>
            @else
                <flux:breadcrumbs.item>{{ __('ui.slideshows.new') }}</flux:breadcrumbs.item>
            @endif
        </x-workspace-breadcrumbs>

        <flux:heading size="xl" level="1">{{ $slideshow?->name ?? __('ui.slideshows.new') }}</flux:heading>
    </div>

    <nav aria-label="{{ __('ui.slideshows.wizard.label') }}">
        <ol class="flex flex-wrap items-center gap-2">
            @foreach ($steps as $key => $url)
                <li class="flex items-center gap-2">
                    @unless ($loop->first)
                        <flux:icon.chevron-right variant="micro" class="text-zinc-400" />
                    @endunless

                    @if ($key === $section)
                        <span
                            aria-current="step"
                            class="flex items-center gap-2 text-sm font-medium text-zinc-800 dark:text-white"
                        >
                            <flux:badge size="sm" color="blue">{{ $loop->iteration }}</flux:badge>
                            {{ __('ui.slideshows.wizard.steps.'.$key) }}
                        </span>
                    @elseif ($url)
                        <a
                            href="{{ $url }}"
                            class="flex items-center gap-2 text-sm text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-white"
                            wire:navigate
                        >
                            <flux:badge size="sm">{{ $loop->iteration }}</flux:badge>
                            {{ __('ui.slideshows.wizard.steps.'.$key) }}
                        </a>
                    @else
                        <span class="flex items-center gap-2 text-sm text-zinc-400 dark:text-zinc-500">
                            <flux:badge size="sm">{{ $loop->iteration }}</flux:badge>
                            {{ __('ui.slideshows.wizard.steps.'.$key) }}
                        </span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>

    {{ $slot }}
</div>
