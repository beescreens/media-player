<?php

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceJoinRequest;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Workspace $workspace;

    public function mount(): void
    {
        $this->authorize('viewSettings', $this->workspace);
    }

    /**
     * Get the members of the workspace, with their role.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function members(): Collection
    {
        return $this->workspace->members()->orderBy('name')->orderBy('users.id')->get();
    }

    /**
     * Get the pending requests to join the workspace, oldest first.
     *
     * @return Collection<int, WorkspaceJoinRequest>
     */
    #[Computed]
    public function joinRequests(): Collection
    {
        return $this->workspace->joinRequests()->with('user')->oldest()->get();
    }

    /**
     * Enable the invitation link, or replace it with a new one: the previous link stops working.
     */
    public function enableInvitationLink(): void
    {
        $this->authorize('update', $this->workspace);

        $this->workspace->enableInvitationLink();

        Flux::modal('regenerate-invitation-link')->close();
        Flux::toast(text: __('ui.workspaces.settings.invitation.enabled'), variant: 'success');
    }

    public function disableInvitationLink(): void
    {
        $this->authorize('update', $this->workspace);

        $this->workspace->disableInvitationLink();

        Flux::toast(text: __('ui.workspaces.settings.invitation.disabled_toast'));
    }

    public function approve(int $joinRequestId): void
    {
        $this->authorize('update', $this->workspace);

        $joinRequest = $this->workspace->joinRequests()->with('user')->findOrFail($joinRequestId);

        DB::transaction(function () use ($joinRequest): void {
            $this->workspace->members()->syncWithoutDetaching([
                $joinRequest->user_id => ['role' => WorkspaceRole::Member],
            ]);
            $joinRequest->delete();
        });

        Flux::toast(text: __('ui.workspaces.settings.requests.approved', ['name' => $joinRequest->user->displayName()]), variant: 'success');
    }

    public function reject(int $joinRequestId): void
    {
        $this->authorize('update', $this->workspace);

        $joinRequest = $this->workspace->joinRequests()->with('user')->findOrFail($joinRequestId);
        $joinRequest->delete();

        Flux::toast(text: __('ui.workspaces.settings.requests.rejected', ['name' => $joinRequest->user->displayName()]));
    }

    /**
     * Change the role of a member. The last owner cannot become a member.
     */
    public function updateRole(int $userId, string $role): void
    {
        $this->authorize('update', $this->workspace);

        $member = $this->workspace->members()->findOrFail($userId);

        Validator::validate(['role' => $role], ['role' => ['required', Rule::enum(WorkspaceRole::class)]]);

        if (WorkspaceRole::from($role) === WorkspaceRole::Member) {
            $this->ensureIsNotLastOwner($member);
        }

        $this->workspace->members()->updateExistingPivot($member->getKey(), ['role' => $role]);

        Flux::toast(text: __('ui.workspaces.settings.members.role_updated', ['name' => $member->displayName()]), variant: 'success');
    }

    /**
     * Remove another member from the workspace. Members leave by themselves
     * from the general settings; the last owner cannot be removed.
     */
    public function removeMember(int $userId): void
    {
        $this->authorize('update', $this->workspace);

        abort_if($userId === auth()->id(), 403);

        Flux::modal("remove-member-{$userId}")->close();

        $member = $this->workspace->members()->findOrFail($userId);

        $this->ensureIsNotLastOwner($member);

        $this->workspace->members()->detach($member);

        Flux::toast(text: __('ui.workspaces.settings.members.removed', ['name' => $member->displayName()]));
    }

    public function render(): View
    {
        return $this->view()
            ->title(__('ui.workspaces.settings.heading', ['name' => $this->workspace->displayName()]))
            ->layoutData(['description' => __('ui.workspaces.settings.description')]);
    }

    /**
     * @throws ValidationException when the member is the only owner of the workspace
     */
    private function ensureIsNotLastOwner(User $member): void
    {
        if ($this->workspace->isLastOwner($member)) {
            throw ValidationException::withMessages(['members' => __('ui.workspaces.settings.members.last_owner')]);
        }
    }
};
?>

<x-workspace-settings :workspace="$workspace" section="members">
    @if (auth()->user()->can('update', $workspace) && $this->joinRequests->isNotEmpty())
        <section class="flex flex-col gap-4">
            <div class="flex items-center gap-2">
                <flux:heading size="lg" level="2">{{ __('ui.workspaces.settings.requests.heading') }}</flux:heading>
                <flux:badge size="sm" color="blue">{{ $this->joinRequests->count() }}</flux:badge>
            </div>

            @foreach ($this->joinRequests as $joinRequest)
                <div
                    wire:key="join-request-{{ $joinRequest->id }}"
                    class="flex flex-wrap items-center justify-between gap-2"
                >
                    <div class="flex flex-col">
                        <flux:text variant="strong">{{ $joinRequest->user->displayName() }}</flux:text>
                        @if ($joinRequest->user->name && $joinRequest->user->email)
                            <flux:text size="sm">{{ $joinRequest->user->email }}</flux:text>
                        @endif
                    </div>

                    <div class="flex gap-2">
                        <flux:button
                            size="sm"
                            variant="primary"
                            icon="check"
                            wire:click="approve({{ $joinRequest->id }})"
                        >
                            {{ __('ui.workspaces.settings.requests.approve') }}
                        </flux:button>
                        <flux:button size="sm" icon="x-mark" wire:click="reject({{ $joinRequest->id }})">
                            {{ __('ui.workspaces.settings.requests.reject') }}
                        </flux:button>
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    @can('update', $workspace)
        <section class="flex flex-col gap-4">
            <div class="flex flex-col gap-1">
                <flux:heading size="lg" level="2">{{ __('ui.workspaces.settings.invitation.heading') }}</flux:heading>
                <flux:text>{{ __('ui.workspaces.settings.invitation.description') }}</flux:text>
            </div>

            @if ($workspace->invitation_token)
                <flux:input
                    :value="route('workspaces.join', $workspace->invitation_token)"
                    :aria-label="__('ui.workspaces.settings.invitation.heading')"
                    readonly
                    copyable
                />

                <div class="flex flex-wrap gap-2">
                    <flux:modal.trigger name="regenerate-invitation-link">
                        <flux:button icon="arrow-path">{{ __('ui.workspaces.settings.invitation.regenerate') }}</flux:button>
                    </flux:modal.trigger>
                    <flux:button icon="no-symbol" wire:click="disableInvitationLink">
                        {{ __('ui.workspaces.settings.invitation.disable') }}
                    </flux:button>
                </div>

                <x-modal
                    name="regenerate-invitation-link"
                    :heading="__('ui.workspaces.settings.invitation.regenerate_confirm.heading')"
                    :description="__('ui.workspaces.settings.invitation.regenerate_confirm.text')"
                >
                    <x-slot:actions>
                        <flux:button variant="primary" wire:click="enableInvitationLink">
                            {{ __('ui.workspaces.settings.invitation.regenerate') }}
                        </flux:button>
                    </x-slot:actions>
                </x-modal>
            @else
                <flux:text>{{ __('ui.workspaces.settings.invitation.disabled') }}</flux:text>

                <div>
                    <flux:button icon="link" wire:click="enableInvitationLink">
                        {{ __('ui.workspaces.settings.invitation.enable') }}
                    </flux:button>
                </div>
            @endif
        </section>
    @endcan

    <section class="flex flex-col gap-4">
        <flux:heading size="lg" level="2">{{ __('ui.workspaces.settings.members.heading') }}</flux:heading>

        @error('members')
            <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
        @enderror

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('ui.workspaces.settings.members.table.columns.name') }}</flux:table.column>
                <flux:table.column>{{ __('ui.workspaces.settings.members.table.columns.role') }}</flux:table.column>
                <flux:table.column>{{ __('ui.workspaces.settings.members.table.columns.actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->members as $member)
                    <flux:table.row wire:key="member-{{ $member->id }}">
                        <flux:table.cell>
                            <div class="flex flex-col">
                                <flux:text variant="strong">{{ $member->displayName() }}</flux:text>

                                {{-- Owners and site administrators see the email to tell members apart; it is the display name when there is no name. --}}
                                @if (auth()->user()->can('update', $workspace) && $member->name && $member->email)
                                    <flux:text size="sm">{{ $member->email }}</flux:text>
                                @endif
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            @if (auth()->user()->can('update', $workspace) && $member->isNot(auth()->user()))
                                <flux:select
                                    size="sm"
                                    wire:change="updateRole({{ $member->id }}, $event.target.value)"
                                    :aria-label="__('ui.workspaces.settings.members.role').' - '.$member->displayName()"
                                    class="max-w-40"
                                >
                                    @foreach (WorkspaceRole::cases() as $role)
                                        <flux:select.option
                                            :value="$role->value"
                                            :selected="$member->membership->role === $role"
                                        >
                                            {{ __('ui.workspaces.roles.'.$role->value) }}
                                        </flux:select.option>
                                    @endforeach
                                </flux:select>
                            @else
                                <flux:badge size="sm">{{ __('ui.workspaces.roles.'.$member->membership->role->value) }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            @if (auth()->user()->can('update', $workspace) && $member->isNot(auth()->user()))
                                <flux:modal.trigger name="remove-member-{{ $member->id }}">
                                    <flux:button size="sm" variant="ghost" icon="user-minus">
                                        {{ __('ui.workspaces.settings.members.remove') }}
                                    </flux:button>
                                </flux:modal.trigger>

                                <x-modal
                                    name="remove-member-{{ $member->id }}"
                                    :heading="__('ui.workspaces.settings.members.remove_confirm.heading', ['name' => $member->displayName()])"
                                    :description="__('ui.workspaces.settings.members.remove_confirm.text')"
                                >
                                    <x-slot:actions>
                                        <flux:button variant="danger" wire:click="removeMember({{ $member->id }})">
                                            {{ __('ui.workspaces.settings.members.remove') }}
                                        </flux:button>
                                    </x-slot:actions>
                                </x-modal>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </section>
</x-workspace-settings>
