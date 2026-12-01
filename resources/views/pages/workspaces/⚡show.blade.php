<?php

use App\Models\Workspace;
use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    public Workspace $workspace;

    /**
     * Count the requests to join waiting for the signed-in user's approval.
     */
    public function pendingRequestsCount(): int
    {
        return auth()->user()->can('update', $this->workspace) ? $this->workspace->joinRequests()->count() : 0;
    }

    public function render(): View
    {
        return $this->view()->title($this->workspace->displayName());
    }
};
?>

<div class="flex flex-col gap-6">
    <x-workspace-admin-notice :workspace="$workspace" />

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <x-workspace-breadcrumbs :workspace="$workspace" class="mb-4" />

            <flux:heading size="xl" level="1">{{ $workspace->displayName() }}</flux:heading>
            <flux:text>
                {{ $workspace->isPersonal() ? __('ui.workspaces.personal_hint') : trans_choice('ui.workspaces.members_count', $workspace->members()->count()) }}
            </flux:text>
        </div>

        @can('viewSettings', $workspace)
            {{-- Pending requests are shown on the button, which then opens the members settings where they are handled. --}}
            @if (($pendingRequestsCount = $this->pendingRequestsCount()) > 0)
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
    </div>

    <flux:text>{{ __('ui.workspaces.show.empty') }}</flux:text>
</div>
