@auth
    @php
        $user = auth()->user();
        $currentWorkspace = $user->currentWorkspace();
    @endphp

    {{--
        The signed-in user's menu. The button shows their initials; it names the current workspace to screen
        readers only, as the slideshow pages already show it. Opening a workspace from the list switches to it,
        and "Manage workspaces" is where they are created.
        The arrow is hidden on phones, to leave room for the navigation.
    --}}
    <flux:dropdown align="end">
        <flux:profile
            :avatar:name="$user->displayName()"
            :aria-label="__('ui.common.auth.account_menu', ['name' => $currentWorkspace->displayName()])"
            class="max-sm:[&>div:last-child]:hidden"
        />

        <flux:menu>
            <div class="flex flex-col items-start gap-1 px-2 py-1.5">
                <flux:heading>{{ $user->displayName() }}</flux:heading>

                @if ($user->is_admin)
                    <flux:badge size="sm">{{ __('ui.common.administrator') }}</flux:badge>
                @endif
            </div>

            <flux:menu.group :heading="__('ui.workspaces.title')">
                {{-- Only the list scrolls, so the rest of the menu stays in reach. --}}
                <div class="max-h-60 overflow-y-auto">
                    @foreach ($user->workspaces()->personalFirst()->get() as $workspace)
                        <flux:menu.item
                            :icon="$workspace->is($currentWorkspace) ? 'check' : null"
                            :href="route('workspaces.show', $workspace)"
                            :aria-current="$workspace->is($currentWorkspace) ? 'true' : null"
                            wire:navigate
                        >
                            <span class="max-w-64 truncate">{{ $workspace->displayName() }}</span>
                        </flux:menu.item>
                    @endforeach
                </div>

                <flux:menu.item icon="cog-6-tooth" :href="route('workspaces.index')" wire:navigate>
                    {{ __('ui.workspaces.index.title') }}
                </flux:menu.item>
            </flux:menu.group>

            @can('viewAny', App\Models\User::class)
                <flux:menu.group :heading="__('ui.admin.title')">
                    <flux:menu.item icon="users" :href="route('admin.users')" wire:navigate>
                        {{ __('ui.admin.users.title') }}
                    </flux:menu.item>

                    @can('viewAny', App\Models\Workspace::class)
                        <flux:menu.item icon="building-office-2" :href="route('admin.workspaces')" wire:navigate>
                            {{ __('ui.admin.workspaces.title') }}
                        </flux:menu.item>
                    @endcan
                </flux:menu.group>
            @endcan

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                    {{ __('ui.common.auth.sign_out') }}
                </flux:menu.item>
            </form>
        </flux:menu>
    </flux:dropdown>
@else
    <flux:button variant="primary" size="sm" icon="arrow-right-end-on-rectangle" :href="route('login')">
        {{ __('ui.common.auth.sign_in') }}
    </flux:button>
@endauth
