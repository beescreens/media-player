@auth
    <flux:dropdown align="end">
        <flux:profile :avatar:name="auth()->user()->displayName()" :aria-label="__('ui.common.auth.account_menu')" />

        <flux:menu>
            <div class="flex flex-col items-start gap-1 px-2 py-1.5">
                <flux:heading>{{ auth()->user()->displayName() }}</flux:heading>

                @if (auth()->user()->is_admin)
                    <flux:badge size="sm">{{ __('ui.common.administrator') }}</flux:badge>
                @endif
            </div>

            <flux:menu.separator />

            @can('viewAny', App\Models\User::class)
                <flux:menu.item icon="users" :href="route('admin.users')" wire:navigate>
                    {{ __('ui.admin.users.title') }}
                </flux:menu.item>
            @endcan

            @can('viewAny', App\Models\Workspace::class)
                <flux:menu.item icon="building-office-2" :href="route('admin.workspaces')" wire:navigate>
                    {{ __('ui.admin.workspaces.title') }}
                </flux:menu.item>

                <flux:menu.separator />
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
