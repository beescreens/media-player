<?php

use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    public function render(): View
    {
        return $this->view()
            ->title(__('ui.login.title'))
            ->layoutData(['description' => __('ui.login.description')]);
    }
};
?>

<div class="mx-auto flex w-full max-w-sm flex-col gap-6">
    <div class="flex flex-col gap-1">
        <flux:heading size="xl" level="1">{{ __('ui.login.title') }}</flux:heading>
        <flux:text>{{ __('ui.login.introduction') }}</flux:text>
    </div>

    <div class="flex flex-col gap-3">
        <flux:button variant="primary" icon="academic-cap" :href="route('eduid.redirect')" class="w-full">
            {{ __('ui.login.with_eduid') }}
        </flux:button>

        <flux:button icon="code-bracket" :href="route('github.redirect')" class="w-full">
            {{ __('ui.login.with_github') }}
        </flux:button>
    </div>
</div>
