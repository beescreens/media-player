@props(['workspace'])

@php($isMember = $workspace->hasMember(auth()->user()))

{{--
    The trail starts from the workspace, whose page lists its slideshows: that page itself needs no trail.
    A site administrator who is not a member reached the workspace from the administration, so their trail starts there.
    Items passed in the slot come after the workspace, which then links to it.
--}}
@unless ($isMember && $slot->isEmpty())
    <flux:breadcrumbs {{ $attributes }}>
        @unless ($isMember)
            <flux:breadcrumbs.item>{{ __('ui.admin.title') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item :href="route('admin.workspaces')" wire:navigate>
                {{ __('ui.admin.workspaces.title') }}
            </flux:breadcrumbs.item>
        @endunless

        @if ($slot->isEmpty())
            <flux:breadcrumbs.item>{{ $workspace->displayName() }}</flux:breadcrumbs.item>
        @else
            <flux:breadcrumbs.item :href="route('workspaces.show', $workspace)" wire:navigate>
                {{ $workspace->displayName() }}
            </flux:breadcrumbs.item>

            {{ $slot }}
        @endif
    </flux:breadcrumbs>
@endunless
