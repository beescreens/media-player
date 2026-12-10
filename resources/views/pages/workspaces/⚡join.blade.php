<?php

use App\Models\Workspace;
use Flux\Flux;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public string $token;

    public Workspace $workspace;

    /**
     * Find the workspace of the invitation link; a disabled or replaced link is not found.
     */
    public function mount(string $token): void
    {
        $this->token = $token;
        $this->workspace = $this->findWorkspace();
    }

    /**
     * Ask to join the workspace; an owner then approves or rejects the request.
     */
    public function requestToJoin(): void
    {
        $this->workspace = $this->findWorkspace();

        $this->authorize('requestToJoin', $this->workspace);

        $this->workspace->joinRequests()->create(['user_id' => auth()->id()]);

        Flux::toast(text: __('ui.workspaces.join.requested'), variant: 'success');
    }

    /**
     * Get the invitation text, naming the owners so people know whose workspace
     * they are asking to join. Owners without a name are left out, so their
     * email is never revealed to people outside the workspace.
     */
    public function invitation(): string
    {
        $names = collect($this->workspace->ownerNames());

        if ($names->isEmpty()) {
            return __('ui.workspaces.join.invitation');
        }

        return __('ui.workspaces.join.invitation_with_owners', [
            'owners' => $names->join(', ', ' '.__('ui.common.and').' '),
        ]);
    }

    public function render(): View
    {
        return $this->view()->title(__('ui.workspaces.join.title', ['name' => $this->workspace->displayName()]));
    }

    private function findWorkspace(): Workspace
    {
        return Workspace::whereNull('personal_user_id')->where('invitation_token', $this->token)->firstOrFail();
    }
};
?>

<div class="flex flex-col gap-6">
    <flux:heading
        size="xl"
        level="1"
    >{{ __('ui.workspaces.join.title', ['name' => $workspace->displayName()]) }}</flux:heading>

    @if ($workspace->hasMember(auth()->user()))
        <flux:text>{{ __('ui.workspaces.join.already_member') }}</flux:text>

        <div>
            <flux:button variant="primary" :href="route('workspaces.show', $workspace)" wire:navigate>
                {{ __('ui.workspaces.join.open') }}
            </flux:button>
        </div>
    @elseif ($workspace->joinRequests()->where('user_id', auth()->id())->exists())
        <flux:callout icon="clock" :heading="__('ui.workspaces.join.pending')" />
    @else
        <flux:text>{{ $this->invitation() }}</flux:text>

        <div>
            <flux:button variant="primary" icon="user-plus" wire:click="requestToJoin">
                {{ __('ui.workspaces.join.request') }}
            </flux:button>
        </div>
    @endif
</div>
