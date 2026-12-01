<?php

use App\Enums\SlideshowVisibility;
use App\Models\Slideshow;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    /**
     * Go back to the first page of public slideshows when the search changes.
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Get the slideshows of the signed-in user's workspaces, by name; none for guests.
     *
     * @return Collection<int, Slideshow>
     */
    #[Computed]
    public function mySlideshows(): Collection
    {
        if (auth()->guest()) {
            return new Collection;
        }

        return Slideshow::query()
            ->whereIn('workspace_id', auth()->user()->workspaces()->select('workspaces.id'))
            ->tap($this->matchingSearch(...))
            ->with('workspace')
            ->withCount('slides')
            ->orderBy('name')
            ->get();
    }

    /**
     * Get the other public slideshows that have something to play, newest first.
     *
     * @return LengthAwarePaginator<int, Slideshow>
     */
    #[Computed]
    public function publicSlideshows(): LengthAwarePaginator
    {
        return Slideshow::query()
            ->where('visibility', SlideshowVisibility::Public)
            ->whereHas('slides')
            ->whereKeyNot($this->mySlideshows->modelKeys())
            ->tap($this->matchingSearch(...))
            ->with('workspace')
            ->withCount('slides')
            ->latest()
            ->paginate(12);
    }

    public function render(): View
    {
        return $this->view()
            ->title(__('ui.slideshows.title'))
            ->layoutData(['description' => __('ui.slideshows.index.description')]);
    }

    /**
     * Keep the slideshows whose name or description contains the search.
     *
     * @param  Builder<Slideshow>  $query
     */
    private function matchingSearch(Builder $query): void
    {
        $search = trim($this->search);

        $query->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
            ->whereLike('name', "%{$search}%")
            ->orWhereLike('description', "%{$search}%")));
    }
};
?>

<div class="flex flex-col gap-10">
    <div class="flex flex-col gap-1">
        <flux:heading size="xl" level="1">{{ __('ui.slideshows.title') }}</flux:heading>
        <flux:text>{{ __('ui.slideshows.index.description') }}</flux:text>
    </div>

    <flux:input
        wire:model.live.debounce.300ms="search"
        icon="magnifying-glass"
        type="search"
        :placeholder="__('ui.slideshows.index.search')"
        :aria-label="__('ui.slideshows.index.search')"
        class="max-w-sm"
    />

    @auth
        <section class="flex flex-col gap-4">
            <flux:heading size="lg" level="2">{{ __('ui.slideshows.index.mine') }}</flux:heading>

            @if ($this->mySlideshows->isEmpty())
                <flux:text>{{ trim($search) === '' ? __('ui.slideshows.index.mine_empty') : __('ui.slideshows.index.no_results') }}</flux:text>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->mySlideshows as $slideshow)
                        <x-slideshow-card
                            wire:key="my-slideshow-{{ $slideshow->id }}"
                            :slideshow="$slideshow"
                            :href="route('slideshows.show', $slideshow)"
                            :subtitle="$slideshow->workspace->displayName()"
                        />
                    @endforeach
                </div>
            @endif
        </section>
    @endauth

    <section class="flex flex-col gap-4">
        <flux:heading size="lg" level="2">{{ __('ui.slideshows.index.public') }}</flux:heading>

        @if ($this->publicSlideshows->isEmpty())
            <flux:text>{{ trim($search) === '' ? __('ui.slideshows.index.public_empty') : __('ui.slideshows.index.no_results') }}</flux:text>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->publicSlideshows as $slideshow)
                    {{-- Personal workspaces are not named, so the person they belong to stays private. --}}
                    <x-slideshow-card
                        wire:key="public-slideshow-{{ $slideshow->id }}"
                        :slideshow="$slideshow"
                        :href="route('slideshows.show', $slideshow)"
                        :subtitle="$slideshow->workspace->isPersonal() ? null : $slideshow->workspace->name"
                    />
                @endforeach
            </div>

            <flux:pagination :paginator="$this->publicSlideshows" />
        @endif
    </section>
</div>
