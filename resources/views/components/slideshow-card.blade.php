@props(['slideshow', 'href', 'subtitle' => null, 'target' => null])

{{-- A card covered by its link, like the workspace cards; slides_count must be loaded. --}}
<flux:card {{ $attributes->class('relative flex flex-col gap-2 transition-colors hover:bg-zinc-50 has-[a:focus-visible]:ring-2 has-[a:focus-visible]:ring-(--color-accent) dark:hover:bg-zinc-700/50') }}>
    <flux:heading size="lg" class="flex items-center gap-2">
        <a
            class="after:absolute after:inset-0 after:rounded-xl focus-visible:outline-none"
            href="{{ $href }}"
            @if ($target) target="{{ $target }}" @else wire:navigate @endif
        >
            {{ $slideshow->name }}
        </a>

        <flux:icon name="arrow-right" variant="micro" class="ml-auto shrink-0 text-zinc-400" />
    </flux:heading>

    @if ($subtitle)
        <flux:text size="sm">{{ $subtitle }}</flux:text>
    @endif

    <div class="flex items-center gap-2">
        <flux:badge size="sm">{{ $slideshow->visibility->label() }}</flux:badge>
        <flux:text size="sm">{{ trans_choice('ui.slideshows.slides_count', $slideshow->slides_count) }}</flux:text>
    </div>
</flux:card>
