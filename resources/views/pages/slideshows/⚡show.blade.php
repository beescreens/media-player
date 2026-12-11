<?php

use App\Enums\SlideshowVisibility;
use App\Livewire\Concerns\AuthorizesVisitors;
use App\Models\Slideshow;
use Flux\Flux;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    use AuthorizesVisitors;

    public Slideshow $slideshow;

    /**
     * Show the preview to everyone who can play the slideshow.
     */
    public function mount(): void
    {
        $this->authorizeOrSignIn('play', $this->slideshow);
    }

    public function delete(): void
    {
        $this->authorize('delete', $this->slideshow);

        $this->slideshow->delete();

        Flux::toast(text: __('ui.slideshows.show.deleted', ['name' => $this->slideshow->name]));

        $this->redirectRoute('workspaces.show', $this->slideshow->workspace, navigate: true);
    }

    public function render(): View
    {
        return $this->view()->title($this->slideshow->name);
    }
};
?>

@php
    $slides = $slideshow->slides()->get();
    $total = $slideshow->setRelation('slides', $slides)->totalDuration();
    $canManage = auth()->user()?->can('update', $slideshow) ?? false;
@endphp

<div class="flex flex-col gap-8">
    @if ($canManage)
        <x-workspace-admin-notice :workspace="$slideshow->workspace" />
    @endif

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            {{--
                Visitors only see the workspace of a public slideshow, when they can open it: a link to a slideshow
                does not reveal where it comes from.
            --}}
            @if ($canManage)
                <x-workspace-breadcrumbs :workspace="$slideshow->workspace" class="mb-4">
                    <flux:breadcrumbs.item>{{ $slideshow->name }}</flux:breadcrumbs.item>
                </x-workspace-breadcrumbs>
            @elseif ($slideshow->visibility === SlideshowVisibility::Public && Gate::allows('viewPublicPage', $slideshow->workspace))
                <flux:breadcrumbs class="mb-4">
                    <flux:breadcrumbs.item :href="route('workspaces.show', $slideshow->workspace)" wire:navigate>
                        {{ $slideshow->workspace->displayName() }}
                    </flux:breadcrumbs.item>
                    <flux:breadcrumbs.item>{{ $slideshow->name }}</flux:breadcrumbs.item>
                </flux:breadcrumbs>
            @endif

            <flux:heading size="xl" level="1">{{ $slideshow->name }}</flux:heading>

            <div class="flex flex-wrap items-center gap-2">
                <flux:badge size="sm">{{ $slideshow->visibility->label() }}</flux:badge>
                @if ($slideshow->shuffle)
                    <flux:badge size="sm" icon="arrows-right-left">{{ __('ui.slideshows.show.shuffled') }}</flux:badge>
                @endif
                <flux:text size="sm">
                    {{ trans_choice('ui.slideshows.slides_count', $slides->count()) }} · {{ Slideshow::formatDuration($total['seconds']) }}
                    @if ($total['full_videos'] > 0)
                        {{ trans_choice('ui.slideshows.full_videos', $total['full_videos']) }}
                    @endif
                </flux:text>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button variant="primary" icon="play" :href="route('slideshows.play', $slideshow)" target="_blank">
                {{ __('ui.slideshows.show.play') }}
            </flux:button>

            {{-- Copy the links to share the slideshow; who can open them depends on its visibility. --}}
            <div
                x-data="{
                    copy(url) {
                        navigator.clipboard.writeText(url).then(() => $flux.toast({ text: @js(__('ui.slideshows.show.link_copied')), variant: 'success' }))
                    },
                }"
            >
                <flux:dropdown align="end">
                    <flux:button
                        icon="share"
                        icon:trailing="chevron-down"
                    >{{ __('ui.slideshows.show.share') }}</flux:button>

                    <flux:menu>
                        <flux:menu.item icon="link" x-on:click="copy('{{ route('slideshows.show', $slideshow) }}')">
                            {{ __('ui.slideshows.show.copy_page_link') }}
                        </flux:menu.item>
                        <flux:menu.item icon="play" x-on:click="copy('{{ route('slideshows.play', $slideshow) }}')">
                            {{ __('ui.slideshows.show.copy_play_link') }}
                        </flux:menu.item>
                    </flux:menu>
                </flux:dropdown>
            </div>

            @if ($canManage)
                <flux:button icon="pencil-square" :href="route('slideshows.edit', $slideshow)" wire:navigate>
                    {{ __('ui.slideshows.edit.title') }}
                </flux:button>

                <flux:modal.trigger name="delete-slideshow">
                    <flux:button variant="danger" icon="trash">{{ __('ui.slideshows.show.delete') }}</flux:button>
                </flux:modal.trigger>
            @endif
        </div>
    </div>

    @if ($slideshow->description)
        <flux:text class="max-w-2xl whitespace-pre-line">{{ $slideshow->description }}</flux:text>
    @endif

    <section class="flex flex-col gap-4">
        <flux:heading size="lg" level="2">{{ __('ui.slideshows.show.slides') }}</flux:heading>

        @if ($slides->isEmpty())
            <flux:text>{{ __('ui.slideshows.order.empty') }}</flux:text>
        @else
            <ol class="flex flex-wrap gap-3">
                @foreach ($slides as $slide)
                    <li wire:key="slide-{{ $slide->id }}">
                        <x-slide-preview :slide="$slide" class="h-24 w-40" />
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    @if ($canManage)
        <x-modal
            name="delete-slideshow"
            :heading="__('ui.slideshows.show.delete_confirm.heading', ['name' => $slideshow->name])"
            :description="__('ui.slideshows.show.delete_confirm.text')"
        >
            <x-slot:actions>
                <flux:button variant="danger" wire:click="delete">{{ __('ui.slideshows.show.delete') }}</flux:button>
            </x-slot:actions>
        </x-modal>
    @endif
</div>
