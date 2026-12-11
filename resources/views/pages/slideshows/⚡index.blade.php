<?php

use App\Models\Slideshow;
use App\Models\Workspace;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The slideshows of the signed-in user's current workspace. Guests have none:
 * they choose a workspace among those with public slideshows.
 */
new class extends Component
{
    use WithPagination;

    /**
     * The workspace that was current when the page was opened, even if another tab switches since; null for guests.
     */
    public ?Workspace $workspace = null;

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        $this->workspace = auth()->user()?->currentWorkspace();
    }

    /**
     * Get the workspace's slideshows matching the search, by name.
     *
     * @return Collection<int, Slideshow>
     */
    #[Computed]
    public function slideshows(): Collection
    {
        $this->authorize('view', $this->workspace);

        return $this->workspace->slideshows()
            ->matchingSearch($this->search)
            ->withCount('slides')
            ->orderBy('name')
            ->get();
    }

    /**
     * Get the workspaces open to visitors, with how many slideshows they show them, by name.
     *
     * @return LengthAwarePaginator<int, Workspace>
     */
    #[Computed]
    public function publicWorkspaces(): LengthAwarePaginator
    {
        return Workspace::query()
            ->openToVisitors()
            ->withCount(['slideshows' => fn ($query) => $query->listedPublicly()])
            ->orderBy('name')
            ->paginate(12);
    }

    public function render(): View
    {
        return $this->view()
            ->title(__('ui.slideshows.title'))
            ->layoutData(['description' => __('ui.slideshows.index.description')]);
    }
};
?>

<div class="flex flex-col gap-8">
    @if ($workspace !== null)
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex flex-col gap-1">
                <flux:heading size="xl" level="1">{{ __('ui.slideshows.title') }}</flux:heading>
                <flux:text>
                    {{ $workspace->displayName() }} · {{ $workspace->isPersonal() ? __('ui.workspaces.personal_hint') : trans_choice('ui.workspaces.members_count', $workspace->members()->count()) }}
                </flux:text>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-workspace-settings-button :workspace="$workspace" />

                <flux:button variant="primary" icon="plus" :href="route('slideshows.create')" wire:navigate>
                    {{ __('ui.slideshows.new') }}
                </flux:button>
            </div>
        </div>

        <x-slideshow-list :slideshows="$this->slideshows" :search="$search" :empty="__('ui.slideshows.empty')" />
    @else
        <div class="flex flex-col gap-1">
            <flux:heading size="xl" level="1">{{ __('ui.slideshows.title') }}</flux:heading>
            <flux:text>{{ __('ui.slideshows.index.description') }}</flux:text>
        </div>

        @if ($this->publicWorkspaces->isEmpty())
            <flux:text>{{ __('ui.slideshows.index.empty') }}</flux:text>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->publicWorkspaces as $publicWorkspace)
                    {{-- The link covers the whole card, like the slideshow cards. --}}
                    <flux:card
                        wire:key="workspace-{{ $publicWorkspace->id }}"
                        class="relative flex flex-col gap-2 transition-colors hover:bg-zinc-50 has-[a:focus-visible]:ring-2 has-[a:focus-visible]:ring-(--color-accent) dark:hover:bg-zinc-700/50"
                    >
                        <flux:heading size="lg" class="flex items-center gap-2">
                            <a
                                class="after:absolute after:inset-0 after:rounded-xl focus-visible:outline-none"
                                href="{{ route('workspaces.show', $publicWorkspace) }}"
                                wire:navigate
                            >
                                {{ $publicWorkspace->displayName() }}
                            </a>

                            <flux:icon name="arrow-right" variant="micro" class="ml-auto shrink-0 text-zinc-400" />
                        </flux:heading>

                        <flux:text size="sm">
                            {{ trans_choice('ui.workspaces.slideshows_count', $publicWorkspace->slideshows_count) }}
                        </flux:text>
                    </flux:card>
                @endforeach
            </div>

            <flux:pagination :paginator="$this->publicWorkspaces" />
        @endif
    @endif
</div>
