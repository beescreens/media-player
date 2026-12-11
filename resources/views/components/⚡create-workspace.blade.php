<?php

use App\Enums\WorkspaceRole;
use App\Models\Workspace;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    #[Validate('required|string|max:255')]
    public string $name = '';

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

        Flux::toast(text: __('ui.workspaces.create.created', ['name' => $workspace->name]), variant: 'success');

        auth()->user()->switchToWorkspace($workspace);

        $this->redirectRoute('slideshows.index', navigate: true);
    }
};
?>

{{-- Included by the workspaces page, where <flux:modal.trigger name="create-workspace"> opens it. --}}
<div>
    <x-modal
        name="create-workspace"
        submit="create"
        :heading="__('ui.workspaces.create.heading')"
        :description="__('ui.workspaces.create.description')"
    >
        <flux:input
            wire:model.live.debounce.300ms="name"
            :label="__('ui.workspaces.create.name')"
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
                {{ __('ui.workspaces.create.submit') }}
            </flux:button>
        </x-slot:actions>
    </x-modal>
</div>
