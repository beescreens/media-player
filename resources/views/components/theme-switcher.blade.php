<flux:dropdown x-data align="end">
    <flux:button variant="ghost" square :aria-label="__('ui.common.theme_switcher.label')">
        <flux:icon.sun variant="mini" class="dark:hidden" />
        <flux:icon.moon variant="mini" class="hidden dark:block" />
    </flux:button>

    <flux:menu>
        <flux:menu.radio.group x-model="$flux.appearance">
            <flux:menu.radio
                value="light"
                icon="sun"
            >
                {{ __('ui.common.theme_switcher.options.light') }}</flux:menu.radio>
            <flux:menu.radio
                value="dark"
                icon="moon"
            >
                {{ __('ui.common.theme_switcher.options.dark') }}</flux:menu.radio>
            <flux:menu.radio value="system" icon="computer-desktop">
                {{ __('ui.common.theme_switcher.options.system') }}</flux:menu.radio>
        </flux:menu.radio.group>
    </flux:menu>
</flux:dropdown>
