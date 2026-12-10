<?php

use App\Livewire\Concerns\AuthorizesSlideshowPlayback;
use App\Models\Slideshow;
use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    use AuthorizesSlideshowPlayback;

    public Slideshow $slideshow;

    public function mount(): void
    {
        $this->authorizePlayback($this->slideshow);
    }

    public function render(): View
    {
        return $this->view()->layout('layouts::player')->title($this->slideshow->name);
    }
};
?>

<div
    x-data="slideshowPlayer(@js(['slides' => $slideshow->playerSlides(), 'transition' => $slideshow->transition->value, 'shuffle' => $slideshow->shuffle]))"
    x-on:mousemove="revealControls()"
    x-on:keydown.window="onKey($event)"
    class="relative h-full w-full overflow-hidden bg-black"
    wire:ignore
>
    <template x-if="slides.length === 0">
        <div class="flex h-full items-center justify-center">
            <p class="text-lg text-zinc-400">{{ __('ui.slideshows.player.empty') }}</p>
        </div>
    </template>

    {{-- Isolated, so the slides' stacking order never puts them above the controls. --}}
    <div class="absolute inset-0 isolate">
        <template x-for="(slide, index) in slides" :key="slide.id">
            <div
                class="absolute inset-0 flex items-center justify-center bg-black"
                :class="classesFor(index)"
                :data-slide-index="index"
                :aria-hidden="index !== current"
            >
                <template x-if="slide.type === 'image' && isLoaded(index)">
                    <img :src="slide.url" alt="" class="h-full w-full object-contain" />
                </template>

                <template x-if="slide.type === 'video'">
                    <video
                        :src="isLoaded(index) ? slide.url : null"
                        muted
                        playsinline
                        preload="auto"
                        class="h-full w-full object-contain"
                    ></video>
                </template>
            </div>
        </template>
    </div>

    <div
        x-show="controlsVisible || helpVisible"
        x-transition.opacity.duration.300ms
        class="absolute right-4 bottom-4 flex gap-2"
    >
        <template x-if="slides.length > 0">
            <div class="flex gap-2">
                <button
                    type="button"
                    x-on:click="previous()"
                    class="rounded-full bg-black/60 p-3 text-white hover:bg-black/80 focus-visible:outline-2 focus-visible:outline-white"
                    aria-label="{{ __('ui.slideshows.player.previous') }}"
                >
                    <flux:icon.chevron-left class="size-5" />
                </button>

                <button
                    type="button"
                    x-on:click="togglePause()"
                    class="rounded-full bg-black/60 p-3 text-white hover:bg-black/80 focus-visible:outline-2 focus-visible:outline-white"
                    :aria-label="paused ? @js(__('ui.slideshows.player.resume')) : @js(__('ui.slideshows.player.pause'))"
                >
                    <flux:icon.pause x-show="! paused" class="size-5" />
                    <flux:icon.play x-show="paused" x-cloak class="size-5" />
                </button>

                <button
                    type="button"
                    x-on:click="next()"
                    class="rounded-full bg-black/60 p-3 text-white hover:bg-black/80 focus-visible:outline-2 focus-visible:outline-white"
                    aria-label="{{ __('ui.slideshows.player.next') }}"
                >
                    <flux:icon.chevron-right class="size-5" />
                </button>
            </div>
        </template>

        <button
            type="button"
            x-on:click="toggleFullscreen()"
            class="rounded-full bg-black/60 p-3 text-white hover:bg-black/80 focus-visible:outline-2 focus-visible:outline-white"
            aria-label="{{ __('ui.slideshows.player.fullscreen') }}"
        >
            <flux:icon.arrows-pointing-out class="size-5" />
        </button>

        <button
            type="button"
            x-on:click="helpVisible = ! helpVisible"
            class="rounded-full bg-black/60 p-3 text-white hover:bg-black/80 focus-visible:outline-2 focus-visible:outline-white"
            aria-label="{{ __('ui.slideshows.player.shortcuts.title') }}"
            :aria-expanded="helpVisible"
        >
            <flux:icon.question-mark-circle class="size-5" />
        </button>
    </div>

    <div
        x-show="helpVisible"
        x-cloak
        x-transition.opacity.duration.200ms
        class="absolute right-4 bottom-20 w-80 rounded-xl bg-black/80 p-5 text-sm text-white shadow-lg"
        role="dialog"
        aria-label="{{ __('ui.slideshows.player.shortcuts.title') }}"
    >
        <p class="mb-3 font-medium">{{ __('ui.slideshows.player.shortcuts.title') }}</p>

        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5">
            <dt class="font-mono text-zinc-300">
                → {{ __('ui.slideshows.player.shortcuts.or') }} {{ __('ui.slideshows.player.keys.page_down') }} {{ __('ui.slideshows.player.shortcuts.or') }} N
            </dt>
            <dd>{{ __('ui.slideshows.player.shortcuts.next') }}</dd>
            <dt class="font-mono text-zinc-300">
                ← {{ __('ui.slideshows.player.shortcuts.or') }} {{ __('ui.slideshows.player.keys.page_up') }} {{ __('ui.slideshows.player.shortcuts.or') }} P
            </dt>
            <dd>{{ __('ui.slideshows.player.shortcuts.previous') }}</dd>
            <dt class="font-mono text-zinc-300">
                {{ __('ui.slideshows.player.keys.space') }} {{ __('ui.slideshows.player.shortcuts.or') }} K
            </dt>
            <dd>{{ __('ui.slideshows.player.shortcuts.pause') }}</dd>
            <dt class="font-mono text-zinc-300">F</dt>
            <dd>{{ __('ui.slideshows.player.shortcuts.fullscreen') }}</dd>
            <dt class="font-mono text-zinc-300">{{ __('ui.slideshows.player.keys.home') }}</dt>
            <dd>{{ __('ui.slideshows.player.shortcuts.first') }}</dd>
            <dt class="font-mono text-zinc-300">{{ __('ui.slideshows.player.keys.end') }}</dt>
            <dd>{{ __('ui.slideshows.player.shortcuts.last') }}</dd>
            <dt class="font-mono text-zinc-300">? {{ __('ui.slideshows.player.shortcuts.or') }} H</dt>
            <dd>{{ __('ui.slideshows.player.shortcuts.help') }}</dd>
        </dl>
    </div>
</div>
