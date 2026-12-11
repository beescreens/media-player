<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <title>{{ isset($title) ? $title.' - '.config('app.name') : config('app.name') }}</title>

    @isset($description)
        <meta name="description" content="{{ $description }}" />
    @endisset

    @fonts

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles
    @fluxAppearance
</head>
<body class="min-h-screen bg-white antialiased dark:bg-zinc-800">
    <flux:header container class="border-b border-zinc-200 dark:border-zinc-700">
        <flux:brand :href="route('home')" :name="config('app.name')" wire:navigate />

        <flux:navbar class="sm:ms-2">
            <flux:navbar.item
                class="max-sm:px-2"
                icon="play-circle"
                :href="route('slideshows.index')"
                :current="request()->routeIs('slideshows.*', 'workspaces.show')"
                wire:navigate
            >
                {{-- Only the icon is shown on phones; the label stays available to screen readers. --}}
                <span class="max-sm:sr-only">{{ __('ui.slideshows.title') }}</span>
            </flux:navbar.item>
        </flux:navbar>

        <flux:spacer />

        <div class="flex items-center sm:gap-2">
            <x-theme-switcher />

            <livewire:locale-switcher />

            <x-user-menu />
        </div>
    </flux:header>

    <flux:main container>
        @session('error')
            <flux:callout variant="danger" icon="exclamation-triangle" :heading="$value" class="mb-6" />
        @endsession

        {{ $slot }}
    </flux:main>

    @persist('toast')
        <flux:toast />
    @endpersist

    @livewireScripts
    @fluxScripts
</body>
</html>
