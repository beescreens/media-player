@props(['workspace', 'section'])

@php
    $sectionTitle = __('ui.workspaces.settings.'.$section.'.heading');
    $pendingRequestsCount = auth()->user()->can('update', $workspace) ? $workspace->joinRequests()->count() : 0;
@endphp

<div class="flex flex-col gap-8">
    <x-workspace-admin-notice :workspace="$workspace" />

    <div class="flex flex-col gap-1">
        {{-- The settings open on the general section, so only the other sections add a level to the trail. --}}
        <x-workspace-breadcrumbs :workspace="$workspace" class="mb-4">
            @if ($section === 'general')
                <flux:breadcrumbs.item>{{ __('ui.workspaces.settings.title') }}</flux:breadcrumbs.item>
            @else
                <flux:breadcrumbs.item :href="route('workspaces.settings', $workspace)" wire:navigate>
                    {{ __('ui.workspaces.settings.title') }}
                </flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ $sectionTitle }}</flux:breadcrumbs.item>
            @endif
        </x-workspace-breadcrumbs>

        <flux:heading size="xl" level="1">
            {{ __('ui.workspaces.settings.heading', ['name' => $workspace->displayName()]) }}
        </flux:heading>
    </div>

    <div class="flex flex-col gap-8 md:flex-row">
        <flux:navlist :aria-label="__('ui.workspaces.settings.title')" class="shrink-0 md:w-48">
            <flux:navlist.item
                icon="cog-6-tooth"
                :href="route('workspaces.settings', $workspace)"
                :current="$section === 'general'"
                wire:navigate
            >
                {{ __('ui.workspaces.settings.general.heading') }}
            </flux:navlist.item>
            <flux:navlist.item
                icon="users"
                :href="route('workspaces.settings.members', $workspace)"
                :current="$section === 'members'"
                :badge="$pendingRequestsCount > 0 ? $pendingRequestsCount : null"
                wire:navigate
            >
                {{ __('ui.workspaces.settings.members.heading') }}
            </flux:navlist.item>
        </flux:navlist>

        <div class="flex min-w-0 flex-1 flex-col gap-10">{{ $slot }}</div>
    </div>
</div>
