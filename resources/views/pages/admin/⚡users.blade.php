<?php

use App\Enums\Role;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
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
     * Set the role of the given user, or remove it when the role is empty.
     */
    public function updateRole(int $userId, string $role): void
    {
        $user = User::findOrFail($userId);

        $this->authorize('updateRole', $user);

        Validator::validate(
            ['role' => $role === '' ? null : $role],
            ['role' => ['nullable', Rule::enum(Role::class)]],
        );

        $user->forceFill(['role' => Role::tryFrom($role)])->save();

        Flux::toast(
            text: __('ui.admin.users.role_updated', ['name' => $user->displayName()]),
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
            <flux:table.column>{{ __('ui.admin.users.table.columns.role') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->users as $user)
                <flux:table.row wire:key="user-{{ $user->id }}">
                    <flux:table.cell variant="strong">{{ $user->name }}</flux:table.cell>
                    <flux:table.cell>{{ $user->email }}</flux:table.cell>
                    <flux:table.cell>
                        @can('updateRole', $user)
                            <flux:select
                                size="sm"
                                wire:change="updateRole({{ $user->id }}, $event.target.value)"
                                :aria-label="__('ui.admin.users.table.columns.role').' - '.$user->displayName()"
                                class="max-w-48"
                            >
                                <flux:select.option value="" :selected="$user->role === null">
                                    {{ __('ui.admin.users.no_role') }}
                                </flux:select.option>

                                @foreach (Role::cases() as $role)
                                    <flux:select.option :value="$role->value" :selected="$user->role === $role">
                                        {{ __('ui.common.roles.'.$role->value) }}
                                    </flux:select.option>
                                @endforeach
                            </flux:select>
                        @else
                            <div class="flex items-center gap-2">
                                <flux:badge size="sm">
                                    {{ $user->role ? __('ui.common.roles.'.$user->role->value) : __('ui.admin.users.no_role') }}
                                </flux:badge>
                                <flux:text size="sm">{{ __('ui.admin.users.own_role') }}</flux:text>
                            </div>
                        @endcan
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="3">{{ __('ui.admin.users.table.empty') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
