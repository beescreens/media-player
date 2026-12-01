@props(['workspace'])

{{--
    A site administrator who is not a member reached the workspace from the administration, so the trail starts there.
    Items passed in the slot come after the workspace, which then links to it.
--}}
<flux:breadcrumbs {{ $attributes }}>
    @if ($workspace->hasMember(auth()->user()))
        <flux:breadcrumbs.item :href="route('workspaces.index')" wire:navigate>
            {{ __('ui.workspaces.index.title') }}
        </flux:breadcrumbs.item>
    @else
        <flux:breadcrumbs.item>{{ __('ui.admin.title') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item :href="route('admin.workspaces')" wire:navigate>
            {{ __('ui.admin.workspaces.title') }}
        </flux:breadcrumbs.item>
    @endif

    @if ($slot->isEmpty())
        <flux:breadcrumbs.item>{{ $workspace->displayName() }}</flux:breadcrumbs.item>
    @else
        <flux:breadcrumbs.item :href="route('workspaces.show', $workspace)" wire:navigate>
            {{ $workspace->displayName() }}
        </flux:breadcrumbs.item>

        {{ $slot }}
    @endif
</flux:breadcrumbs>
