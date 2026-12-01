@auth
    @php
        $workspaces = auth()->user()->workspaces()->orderByRaw('personal_user_id is null')->orderBy('name')->get();
        $currentWorkspace = request()->route('workspace');
    @endphp

    <flux:separator vertical variant="subtle" class="mx-2 my-4" />

    <flux:dropdown>
        <flux:button
            variant="ghost"
            size="sm"
            :icon="match (true) {
                ! $currentWorkspace instanceof App\Models\Workspace => 'squares-2x2',
                $currentWorkspace->isPersonal() => 'user',
                default => 'user-group',
            }"
            icon:trailing="chevron-down"
            :aria-label="__('ui.workspaces.switcher.label')"
        >
            {{ $currentWorkspace instanceof App\Models\Workspace ? $currentWorkspace->displayName() : __('ui.workspaces.index.title') }}
        </flux:button>

        <flux:menu>
            @forelse ($workspaces as $workspace)
                <flux:menu.item
                    wire:key="workspace-switcher-{{ $workspace->id }}"
                    :href="route('workspaces.show', $workspace)"
                    :icon="$workspace->isPersonal() ? 'user' : 'user-group'"
                    :icon:trailing="$currentWorkspace instanceof App\Models\Workspace && $currentWorkspace->is($workspace) ? 'check' : null"
                    wire:navigate
                >
                    {{ $workspace->displayName() }}
                </flux:menu.item>
            @empty
                <flux:menu.item disabled> {{ __('ui.workspaces.switcher.empty') }} </flux:menu.item>
            @endforelse

            <flux:menu.separator />

            <flux:menu.item icon="squares-2x2" :href="route('workspaces.index')" wire:navigate>
                {{ __('ui.workspaces.switcher.all') }}
            </flux:menu.item>
        </flux:menu>
    </flux:dropdown>
@endauth
