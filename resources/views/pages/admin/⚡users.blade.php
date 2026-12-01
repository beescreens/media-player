<?php

use App\Models\User;
use Flux\Flux;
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
     * Get the users matching the search, by name.
     *
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function users(): LengthAwarePaginator
    {
        return User::query()
            ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('name', "%{$this->search}%")
                ->orWhereLike('email', "%{$this->search}%")))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(25);
    }

    /**
     * Make the given user an administrator, or remove their administrator rights.
     */
    public function updateAdmin(int $userId, bool $isAdmin): void
    {
        $user = User::findOrFail($userId);

        $this->authorize('updateAdmin', $user);

        $user->forceFill(['is_admin' => $isAdmin])->save();

        Flux::toast(
            text: __('ui.admin.users.admin_updated', ['name' => $user->displayName()]),
            variant: 'success',
        );
    }

    public function render(): View
    {
        return $this->view()
            ->title(__('ui.admin.users.title'))
            ->layoutData(['description' => __('ui.admin.users.description')]);
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-1">
        <flux:breadcrumbs class="mb-4">
            <flux:breadcrumbs.item>{{ __('ui.admin.title') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('ui.admin.users.title') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <flux:heading size="xl" level="1">{{ __('ui.admin.users.title') }}</flux:heading>
        <flux:text>{{ __('ui.admin.users.description') }}</flux:text>
    </div>

    <flux:input
        wire:model.live.debounce.300ms="search"
        icon="magnifying-glass"
        type="search"
        :placeholder="__('ui.admin.users.search')"
        :aria-label="__('ui.admin.users.search')"
        class="max-w-sm"
    />

    <flux:table :paginate="$this->users">
        <flux:table.columns>
            <flux:table.column>{{ __('ui.admin.users.table.columns.name') }}</flux:table.column>
            <flux:table.column>{{ __('ui.admin.users.table.columns.email') }}</flux:table.column>
            <flux:table.column>{{ __('ui.admin.users.table.columns.provider') }}</flux:table.column>
            <flux:table.column>{{ __('ui.admin.users.table.columns.administrator') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->users as $user)
                <flux:table.row wire:key="user-{{ $user->id }}">
                    <flux:table.cell variant="strong">{{ $user->name }}</flux:table.cell>
                    <flux:table.cell>{{ $user->email }}</flux:table.cell>
                    <flux:table.cell>{{ $user->provider->label() }}</flux:table.cell>
                    <flux:table.cell>
                        @can('updateAdmin', $user)
                            <flux:switch
                                :checked="$user->is_admin"
                                wire:change="updateAdmin({{ $user->id }}, {{ $user->is_admin ? 'false' : 'true' }})"
                                :aria-label="__('ui.admin.users.table.columns.administrator').' - '.$user->displayName()"
                                align="left"
                            />
                        @else
                            <div class="flex items-center gap-2">
                                <flux:badge size="sm">
                                    {{ $user->is_admin ? __('ui.common.administrator') : __('ui.admin.users.not_admin') }}
                                </flux:badge>
                                <flux:text size="sm">{{ __('ui.admin.users.own_status') }}</flux:text>
                            </div>
                        @endcan
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4">{{ __('ui.admin.users.table.empty') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
