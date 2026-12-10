<?php

use App\Enums\WorkspaceRole;
use App\Models\Workspace;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    #[Url]
    public string $search = '';

    #[Validate('required|string|max:255')]
    public string $name = '';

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
            ->orderByRaw('personal_user_id is null')
            ->orderBy('name')
            ->get();
    }

    /**
     * Determine whether the signed-in user already belongs to a workspace with the name being typed.
     */
    #[Computed]
    public function hasDuplicateName(): bool
    {
        return auth()->user()->hasWorkspaceNamed($this->name);
    }

    /**
     * Create a workspace owned by the signed-in user, then open it.
     */
    public function create(): void
    {
        $this->validate();

        $workspace = DB::transaction(function (): Workspace {
            $workspace = Workspace::create(['name' => $this->name]);
            $workspace->members()->attach(auth()->user(), ['role' => WorkspaceRole::Owner]);

            return $workspace;
        });

        Flux::toast(text: __('ui.workspaces.index.created', ['name' => $workspace->name]), variant: 'success');

        $this->redirectRoute('workspaces.show', $workspace, navigate: true);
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

        <flux:modal.trigger name="create-workspace">
            <flux:button variant="primary" icon="plus">{{ __('ui.workspaces.index.create.heading') }}</flux:button>
        </flux:modal.trigger>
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

    <x-modal
        name="create-workspace"
        submit="create"
        :heading="__('ui.workspaces.index.create.heading')"
        :description="__('ui.workspaces.index.create.description')"
    >
        <flux:input
            wire:model.live.debounce.300ms="name"
            :label="__('ui.workspaces.index.create.name')"
            required
            maxlength="255"
            autofocus
        />

        @if ($this->hasDuplicateName)
            <flux:callout
                variant="warning"
                icon="exclamation-triangle"
                :heading="__('ui.workspaces.duplicate_name', ['name' => Str::squish($name)])"
            />
        @endif

        <x-slot:actions>
            <flux:button type="submit" variant="primary" icon="plus">
                {{ __('ui.workspaces.index.create.submit') }}
            </flux:button>
        </x-slot:actions>
    </x-modal>
</div>
