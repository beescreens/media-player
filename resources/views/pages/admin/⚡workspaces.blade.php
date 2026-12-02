<?php

use App\Models\Workspace;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Get the workspaces matching the search, by their name or the name or email of a member.
     *
     * @return LengthAwarePaginator<int, Workspace>
     */
    #[Computed]
    public function workspaces(): LengthAwarePaginator
    {
        return Workspace::query()
            ->with('personalUser')
            ->withCount(['members', 'slideshows'])
            ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('name', "%{$this->search}%")
                ->orWhereHas('members', fn ($query) => $query
                    ->whereLike('users.name', "%{$this->search}%")
                    ->orWhereLike('users.email', "%{$this->search}%"))))
            ->orderByRaw('personal_user_id is not null')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(25);
    }

    public function render(): View
    {
        return $this->view()
            ->title(__('ui.admin.workspaces.title'))
            ->layoutData(['description' => __('ui.admin.workspaces.description')]);
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-1">
        <flux:breadcrumbs class="mb-4">
            <flux:breadcrumbs.item>{{ __('ui.admin.title') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('ui.admin.workspaces.title') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <flux:heading size="xl" level="1">{{ __('ui.admin.workspaces.title') }}</flux:heading>
        <flux:text>{{ __('ui.admin.workspaces.description') }}</flux:text>
    </div>

    <flux:input
        wire:model.live.debounce.300ms="search"
        icon="magnifying-glass"
        type="search"
        :placeholder="__('ui.admin.workspaces.search')"
        :aria-label="__('ui.admin.workspaces.search')"
        class="max-w-sm"
    />

    <flux:table :paginate="$this->workspaces">
        <flux:table.columns>
            <flux:table.column>{{ __('ui.admin.workspaces.table.columns.name') }}</flux:table.column>
            <flux:table.column>{{ __('ui.admin.workspaces.table.columns.members') }}</flux:table.column>
            <flux:table.column>{{ __('ui.admin.workspaces.table.columns.slideshows') }}</flux:table.column>
            <flux:table.column>{{ __('ui.admin.workspaces.table.columns.created') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->workspaces as $workspace)
                <flux:table.row wire:key="workspace-{{ $workspace->id }}">
                    <flux:table.cell variant="strong">
                        <flux:link :href="route('workspaces.show', $workspace)" wire:navigate>
                            {{
                                $workspace->isPersonal()
                                ? __('ui.admin.workspaces.personal_of', ['name' => $workspace->personalUser->displayName()])
                                : $workspace->name
                            }}
                        </flux:link>
                    </flux:table.cell>
                    <flux:table.cell>{{ $workspace->members_count }}</flux:table.cell>
                    <flux:table.cell>{{ $workspace->slideshows_count }}</flux:table.cell>
                    <flux:table.cell>{{ $workspace->created_at->isoFormat('LL') }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4">{{ __('ui.admin.workspaces.table.empty') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
