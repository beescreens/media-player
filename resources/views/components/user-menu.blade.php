@auth
    <flux:dropdown align="end">
        <flux:profile :name="auth()->user()->displayName()" :aria-label="__('ui.common.auth.account_menu')" />

        <flux:menu>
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
