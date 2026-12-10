<?php

use App\Models\Workspace;
use Flux\Flux;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Workspace $workspace;

    public string $name = '';

    public function mount(): void
    {
        $this->authorize('viewSettings', $this->workspace);

        $this->name = (string) $this->workspace->name;
    }

    /**
     * Determine whether the signed-in user belongs to another workspace with the name being typed.
     */
    #[Computed]
    public function hasDuplicateName(): bool
    {
        return auth()->user()->hasWorkspaceNamed($this->name, except: $this->workspace);
    }

    /**
     * Rename the workspace, then reload the page so the header switcher and the
     * page title show the new name too.
     */
    public function rename(): void
    {
        $this->authorize('update', $this->workspace);

        $this->validate(['name' => 'required|string|max:255']);

        $this->workspace->update(['name' => $this->name]);

        Flux::toast(text: __('ui.workspaces.settings.general.renamed'), variant: 'success');

        $this->redirectRoute('workspaces.settings', $this->workspace, navigate: true);
    }

    public function leave(): void
    {
        $this->authorize('leave', $this->workspace);

        $this->workspace->members()->detach(auth()->user());

        Flux::toast(text: __('ui.workspaces.settings.danger.left', ['name' => $this->workspace->displayName()]));

        $this->redirectRoute('workspaces.index', navigate: true);
    }

    public function delete(): void
    {
        $this->authorize('delete', $this->workspace);

        $this->workspace->delete();

        Flux::toast(text: __('ui.workspaces.settings.danger.deleted', ['name' => $this->workspace->displayName()]));

        $this->redirectRoute('workspaces.index', navigate: true);
    }

    public function render(): View
    {
        return $this->view()
            ->title(__('ui.workspaces.settings.heading', ['name' => $this->workspace->displayName()]))
            ->layoutData(['description' => __('ui.workspaces.settings.description')]);
    }
};
?>

<x-workspace-settings :workspace="$workspace" section="general">
    @can('update', $workspace)
        <section class="flex max-w-lg flex-col gap-6">
            <div class="flex flex-col gap-1">
                <flux:heading size="lg" level="2">{{ __('ui.workspaces.settings.general.details') }}</flux:heading>
                <flux:text>{{ __('ui.workspaces.settings.general.details_description') }}</flux:text>
            </div>

            <form wire:submit="rename" class="flex flex-col gap-6">
                <flux:input
                    wire:model.live.debounce.300ms="name"
                    :label="__('ui.workspaces.settings.general.name')"
                    required
                    maxlength="255"
                />

                @if ($this->hasDuplicateName)
                    <flux:callout
                        variant="warning"
                        icon="exclamation-triangle"
                        :heading="__('ui.workspaces.duplicate_name', ['name' => Str::squish($name)])"
                    />
                @endif

                <div>
                    <flux:button
                        type="submit"
                        variant="primary"
                    >{{ __('ui.workspaces.settings.general.save') }}</flux:button>
                </div>
            </form>
        </section>
    @endcan

    @if ($workspace->hasMember(auth()->user()) || auth()->user()->can('delete', $workspace))
        <section class="flex flex-col gap-6">
            <flux:heading size="lg" level="2">{{ __('ui.workspaces.settings.danger.heading') }}</flux:heading>

            <div class="divide-y divide-red-200 rounded-xl border border-red-200 dark:divide-red-900/60 dark:border-red-900/60">
                @if ($workspace->hasMember(auth()->user()))
                    <div class="flex flex-wrap items-center justify-between gap-4 p-4">
                        <div class="flex flex-col gap-1">
                            <flux:text variant="strong">{{ __('ui.workspaces.settings.danger.leave') }}</flux:text>
                            <flux:text size="sm">
                                @can('leave', $workspace)
                                    {{ __('ui.workspaces.settings.danger.leave_description') }}
                                @else
                                    {{ __('ui.workspaces.settings.danger.last_owner') }}
                                @endcan
                            </flux:text>
                        </div>

                        @can('leave', $workspace)
                            <flux:modal.trigger name="leave-workspace">
                                <flux:button icon="arrow-right-start-on-rectangle">{{ __('ui.workspaces.settings.danger.leave') }}</flux:button>
                            </flux:modal.trigger>
                        @else
                            <flux:button
                                icon="arrow-right-start-on-rectangle"
                                disabled
                            >{{ __('ui.workspaces.settings.danger.leave') }}</flux:button>
                        @endcan
                    </div>
                @endif

                @can('delete', $workspace)
                    <div class="flex flex-wrap items-center justify-between gap-4 p-4">
                        <div class="flex flex-col gap-1">
                            <flux:text variant="strong">{{ __('ui.workspaces.settings.danger.delete') }}</flux:text>
                            <flux:text size="sm">{{ __('ui.workspaces.settings.danger.delete_description') }}</flux:text>
                        </div>

                        <flux:modal.trigger name="delete-workspace">
                            <flux:button
                                variant="danger"
                                icon="trash"
                            >{{ __('ui.workspaces.settings.danger.delete') }}</flux:button>
                        </flux:modal.trigger>
                    </div>
                @endcan
            </div>

            @can('leave', $workspace)
                <x-modal
                    name="leave-workspace"
                    :heading="__('ui.workspaces.settings.danger.leave_confirm.heading', ['name' => $workspace->displayName()])"
                    :description="__('ui.workspaces.settings.danger.leave_confirm.text')"
                >
                    <x-slot:actions>
                        <flux:button
                            variant="danger"
                            wire:click="leave"
                        >{{ __('ui.workspaces.settings.danger.leave') }}</flux:button>
                    </x-slot:actions>
                </x-modal>
            @endcan

            @can('delete', $workspace)
                <x-modal
                    name="delete-workspace"
                    :heading="__('ui.workspaces.settings.danger.delete_confirm.heading', ['name' => $workspace->displayName()])"
                    :description="__('ui.workspaces.settings.danger.delete_confirm.text')"
                >
                    <x-slot:actions>
                        <flux:button
                            variant="danger"
                            wire:click="delete"
                        >{{ __('ui.workspaces.settings.danger.delete') }}</flux:button>
                    </x-slot:actions>
                </x-modal>
            @endcan
        </section>
    @endif
</x-workspace-settings>
