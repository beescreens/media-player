@props([
    'name',
    'heading',
    'description' => null,
    'submit' => null,
])

{{--
    Every modal of the application uses this structure, as in the Flux documentation: a heading (the close button
    sits next to it), an optional description, optional content, then the actions on the right after "Cancel".
    Pass "submit" with a Livewire action to turn the modal into a form; its submit button goes in the "actions" slot.
--}}
<flux:modal :name="$name" {{ $attributes->class('md:w-96') }}>
    <{{ $submit ? 'form' : 'div' }} @if ($submit) wire:submit="{{ $submit }}" @endif class="space-y-6">
        <div>
            <flux:heading size="lg">{{ $heading }}</flux:heading>

            @if ($description)
                <flux:text class="mt-2">{{ $description }}</flux:text>
            @endif
        </div>

        @if ($slot->isNotEmpty())
            <div class="space-y-6">{{ $slot }}</div>
        @endif

        <div class="flex gap-2">
            <flux:spacer />

            <flux:modal.close>
                <flux:button variant="ghost">{{ __('ui.common.cancel') }}</flux:button>
            </flux:modal.close>

            {{ $actions }}
        </div>
    </{{ $submit ? 'form' : 'div' }}>
</flux:modal>
