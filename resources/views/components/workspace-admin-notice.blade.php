@props(['workspace'])

@unless ($workspace->hasMember(auth()->user()))
    @php
        /** Site administrators may see emails, so owners without a name are shown by email or provider ID. */
        $ownerNames = $workspace->owners()->get()->map->displayName()->sort(SORT_NATURAL | SORT_FLAG_CASE);

        $notice = __('ui.workspaces.admin_notice.viewing');

        if ($ownerNames->isNotEmpty()) {
            $notice .= ' '.__('ui.workspaces.admin_notice.owned_by', [
                'owners' => $ownerNames->join(', ', ' '.__('ui.common.and').' '),
            ]);
        }
    @endphp

    <flux:callout icon="shield-check" variant="warning" :heading="$notice" />
@endunless
