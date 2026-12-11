@props(['workspace'])

@can('viewSettings', $workspace)
    @php($pendingRequestsCount = auth()->user()->can('update', $workspace) ? $workspace->joinRequests()->count() : 0)

    {{-- Pending requests are shown on the button, which then opens the members settings where they are handled. --}}
    @if ($pendingRequestsCount > 0)
        <flux:button
            icon="cog-6-tooth"
            :href="route('workspaces.settings.members', $workspace)"
            :aria-label="trans_choice('ui.workspaces.show.settings_with_requests', $pendingRequestsCount)"
            wire:navigate
        >
            {{ __('ui.workspaces.show.settings') }}
            <flux:badge size="sm" color="blue" class="ms-1">{{ $pendingRequestsCount }}</flux:badge>
        </flux:button>
    @else
        <flux:button icon="cog-6-tooth" :href="route('workspaces.settings', $workspace)" wire:navigate>
            {{ __('ui.workspaces.show.settings') }}
        </flux:button>
    @endif
@endcan
