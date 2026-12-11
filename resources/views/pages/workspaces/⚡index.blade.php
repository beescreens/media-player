<?php

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Url]
    public string $search = '';

    /**
     * Get the workspaces of the signed-in user matching the search, their
     * personal one first. The personal workspace has no stored name, so it
     * matches when the search is part of its translated name.
     *
     * @return Collection<int, Workspace>
     */
    #[Computed]
    public function workspaces(): Collection
    {
        $search = trim($this->search);

        return auth()->user()->workspaces()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('name', "%{$search}%")
                ->when(
                    Str::contains(__('ui.workspaces.personal'), $search, ignoreCase: true),
                    fn ($query) => $query->orWhereNotNull('personal_user_id'),
                )))
            ->withCount(['members', 'slideshows'])
            ->personalFirst()
            ->get();
    }

    public function render(): View
    {
        return $this->view()
            ->title(__('ui.workspaces.index.title'))
            ->layoutData(['description' => __('ui.workspaces.index.description')]);
    }
};
?>

<div class="flex flex-col gap-8">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <flux:heading size="xl" level="1">{{ __('ui.workspaces.index.title') }}</flux:heading>
            <flux:text>{{ __('ui.workspaces.index.description') }}</flux:text>
        </div>

        <div>
            <flux:modal.trigger name="create-workspace">
                <flux:button variant="primary" icon="plus">{{ __('ui.workspaces.create.heading') }}</flux:button>
            </flux:modal.trigger>

            <livewire:create-workspace />
        </div>
    </div>

    <flux:input
        wire:model.live.debounce.300ms="search"
        icon="magnifying-glass"
        type="search"
        :placeholder="__('ui.workspaces.index.search')"
        :aria-label="__('ui.workspaces.index.search')"
        class="max-w-sm"
    />

    @if ($this->workspaces->isEmpty())
        <flux:text>{{ __('ui.workspaces.index.empty') }}</flux:text>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($this->workspaces as $workspace)
            {{-- The link covers the whole card; interactive elements added to the card need "relative z-10". --}}
            <flux:card
                wire:key="workspace-{{ $workspace->id }}"
                class="relative flex flex-col gap-2 transition-colors hover:bg-zinc-50 has-[a:focus-visible]:ring-2 has-[a:focus-visible]:ring-(--color-accent) dark:hover:bg-zinc-700/50"
            >
                <flux:heading size="lg" class="flex items-center gap-2">
                    <a
                        class="after:absolute after:inset-0 after:rounded-xl focus-visible:outline-none"
                        href="{{ route('workspaces.show', $workspace) }}"
                        wire:navigate
                    >
                        {{ $workspace->displayName() }}
                    </a>

                    <flux:icon name="arrow-right" variant="micro" class="ml-auto shrink-0 text-zinc-400" />
                </flux:heading>

                <div class="flex items-center gap-2">
                    @unless ($workspace->isPersonal())
                        <flux:badge size="sm">{{ __('ui.workspaces.roles.'.$workspace->membership->role->value) }}</flux:badge>
                    @endunless

                    <flux:text size="sm">
                        {{ $workspace->isPersonal() ? __('ui.workspaces.personal_hint') : trans_choice('ui.workspaces.members_count', $workspace->members_count) }} · {{ trans_choice('ui.workspaces.slideshows_count', $workspace->slideshows_count) }}
                    </flux:text>
                </div>
            </flux:card>
        @endforeach
    </div>
</div>
