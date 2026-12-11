<?php

use App\Livewire\Concerns\AuthorizesVisitors;
use App\Models\Slideshow;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The address of a workspace, used to switch to it and to share it. Its members
 * go on to their slideshows (the RememberCurrentWorkspace middleware made it
 * their current one); visitors see its public slideshows here. Site
 * administrators who are not members see all of them.
 */
new class extends Component
{
    use AuthorizesVisitors;

    public Workspace $workspace;

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        if (auth()->check() && $this->workspace->hasMember(auth()->user())) {
            $this->redirectRoute('slideshows.index');

            return;
        }

        $this->authorizeOrSignIn('viewPublicPage', $this->workspace);
    }

    /**
     * Get the slideshows the visitor can see matching the search, by name.
     *
     * @return Collection<int, Slideshow>
     */
    #[Computed]
    public function slideshows(): Collection
    {
        $this->authorize('viewPublicPage', $this->workspace);

        $canViewAll = auth()->user()?->can('view', $this->workspace) ?? false;

        return $this->workspace->slideshows()
            ->unless($canViewAll, fn (Builder $query) => $query->listedPublicly())
            ->matchingSearch($this->search)
            ->withCount('slides')
            ->orderBy('name')
            ->get();
    }

    public function render(): View
    {
        return $this->view()->title(__('ui.slideshows.title').' - '.$this->workspace->displayName());
    }
};
?>

<div class="flex flex-col gap-8">
    @can('view', $workspace)
        <x-workspace-admin-notice :workspace="$workspace" />
    @endcan

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            @can('view', $workspace)
                <x-workspace-breadcrumbs :workspace="$workspace" class="mb-4" />
            @endcan

            <flux:heading size="xl" level="1">{{ __('ui.slideshows.title') }}</flux:heading>
            <flux:text>{{ $workspace->displayName() }}</flux:text>
        </div>

        <x-workspace-settings-button :workspace="$workspace" />
    </div>

    <x-slideshow-list :slideshows="$this->slideshows" :search="$search" :empty="__('ui.slideshows.none')" />
</div>
