<?php

use App\Models\Slideshow;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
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

    /**
     * Get the workspace's slideshows, by name.
     *
     * @return Collection<int, Slideshow>
     */
    #[Computed]
    public function slideshows(): Collection
    {
        return $this->workspace->slideshows()->withCount('slides')->orderBy('name')->get();
    }

    public function render(): View
    {
        return $this->view()->title($this->workspace->displayName());
    }
};
?>

<div class="flex flex-col gap-8">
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

    <section class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <flux:heading size="lg" level="2">{{ __('ui.slideshows.title') }}</flux:heading>

            @can('create', [Slideshow::class, $workspace])
                <flux:button variant="primary" icon="plus" :href="route('slideshows.create', $workspace)" wire:navigate>
                    {{ __('ui.slideshows.new') }}
                </flux:button>
            @endcan
        </div>

        @if ($this->slideshows->isEmpty())
            <flux:text>{{ __('ui.slideshows.empty') }}</flux:text>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->slideshows as $slideshow)
                    <x-slideshow-card
                        wire:key="slideshow-{{ $slideshow->id }}"
                        :slideshow="$slideshow"
                        :href="route('slideshows.show', $slideshow)"
                    />
                @endforeach
            </div>
        @endif
    </section>
</div>
