<?php

return [
    'common' => [
        'cancel' => 'Cancel',
        'and' => 'and',
        'auth' => [
            'sign_in' => 'Sign in',
            'sign_out' => 'Sign out',
            'account_menu' => 'Account menu',
            'cancelled' => 'Sign-in was cancelled.',
            'failed' => 'Sign-in failed. Please try again.',
        ],
        'administrator' => 'Administrator',
        'locale_switcher' => [
            'label' => 'Change language',
            'options' => [
                'en' => 'English',
                'fr' => 'French',
            ],
        ],
        'theme_switcher' => [
            'label' => 'Change theme',
            'options' => [
                'light' => 'Light',
                'dark' => 'Dark',
                'system' => 'System',
            ],
        ],
    ],
    'home' => [
        'title' => 'Home',
        'description' => 'A media player built with Laravel, Livewire and Flux.',
        'introduction' => 'This page is built with Livewire and Flux.',
        'show_message' => 'Show message',
        'hide_message' => 'Hide message',
        'message' => 'Livewire is up and running.',
    ],
    'login' => [
        'title' => 'Sign in',
        'description' => 'Sign in with Switch edu-ID or GitHub.',
        'introduction' => 'Choose how you want to sign in.',
        'with_eduid' => 'Sign in with Switch edu-ID',
        'with_github' => 'Sign in with GitHub',
    ],
    'workspaces' => [
        'personal' => 'Personal workspace',
        'personal_hint' => 'Only for you',
        'admin_notice' => [
            'viewing' => 'You are viewing this workspace as a site administrator.',
            'owned_by' => 'It is owned by :owners.',
        ],
        'duplicate_name' => 'You are already a member of a workspace named :name. You can still use this name.',
        'members_count' => ':count member|:count members',
        'roles' => [
            'owner' => 'Owner',
            'member' => 'Member',
        ],
        'switcher' => [
            'label' => 'Switch workspace',
            'empty' => 'No workspaces',
            'all' => 'All workspaces',
        ],
        'index' => [
            'title' => 'Workspaces',
            'search' => 'Search workspaces',
            'empty' => 'No workspaces found.',
            'description' => 'The workspaces you are a member of.',
            'create' => [
                'heading' => 'Create a workspace',
                'description' => 'You will be its owner and can invite other people afterwards.',
                'name' => 'Name',
                'submit' => 'Create',
            ],
            'created' => 'Workspace :name created.',
        ],
        'show' => [
            'settings' => 'Settings',
            'settings_with_requests' => 'Settings, :count pending join request|Settings, :count pending join requests',
            'empty' => 'The resources of this workspace will appear here.',
        ],
        'settings' => [
            'title' => 'Settings',
            'heading' => 'Settings of :name',
            'description' => 'Manage the workspace and its members.',
            'general' => [
                'heading' => 'General',
                'details' => 'Details',
                'details_description' => 'How the workspace appears to its members.',
                'name' => 'Name',
                'save' => 'Save',
                'renamed' => 'Workspace renamed.',
            ],
            'invitation' => [
                'heading' => 'Invitation link',
                'description' => 'People who open this link can ask to join. You approve or reject each request.',
                'disabled' => 'The invitation link is disabled.',
                'enable' => 'Enable the link',
                'regenerate' => 'Generate a new link',
                'regenerate_confirm' => [
                    'heading' => 'Generate a new link?',
                    'text' => 'The current link will stop working, so people who have it can no longer ask to join.',
                ],
                'disable' => 'Disable the link',
                'enabled' => 'Invitation link enabled. Any previous link no longer works.',
                'disabled_toast' => 'Invitation link disabled.',
            ],
            'requests' => [
                'heading' => 'Join requests',
                'approve' => 'Approve',
                'reject' => 'Reject',
                'approved' => ':name joined the workspace.',
                'rejected' => 'Request from :name rejected.',
            ],
            'members' => [
                'heading' => 'Members',
                'role' => 'Role',
                'remove' => 'Remove',
                'remove_confirm' => [
                    'heading' => 'Remove :name?',
                    'text' => 'They will lose access to this workspace and will need a new invitation to come back.',
                ],
                'removed' => ':name removed from the workspace.',
                'role_updated' => 'Role of :name updated.',
                'last_owner' => 'The last owner cannot be removed or become a member.',
                'table' => [
                    'columns' => [
                        'name' => 'Name',
                        'role' => 'Role',
                        'actions' => 'Actions',
                    ],
                ],
            ],
            'danger' => [
                'heading' => 'Danger zone',
                'leave' => 'Leave the workspace',
                'leave_confirm' => [
                    'heading' => 'Leave :name?',
                    'text' => 'You will need a new invitation to come back.',
                ],
                'leave_description' => 'You will no longer have access to this workspace.',
                'left' => 'You left :name.',
                'last_owner' => 'Make another member an owner before leaving.',
                'delete' => 'Delete the workspace',
                'delete_confirm' => [
                    'heading' => 'Delete :name?',
                    'text' => 'Everything in it will be deleted for all its members. This cannot be undone.',
                ],
                'delete_description' => 'Deletes the workspace and everything in it for all its members. This cannot be undone.',
                'deleted' => 'Workspace :name deleted.',
            ],
        ],
        'join' => [
            'title' => 'Join :name',
            'invitation' => 'Ask to join this workspace. An owner will review your request.',
            'invitation_with_owners' => 'Ask to join this workspace, owned by :owners. An owner will review your request.',
            'request' => 'Ask to join',
            'requested' => 'Request sent. An owner will review it.',
            'pending' => 'Your request to join this workspace is waiting for an owner\'s approval.',
            'already_member' => 'You are already a member of this workspace.',
            'open' => 'Open the workspace',
        ],
    ],
    'admin' => [
        'title' => 'Administration',
        'users' => [
            'title' => 'Users',
            'description' => 'Choose who can administer the application.',
            'search' => 'Search by name or email',
            'not_admin' => 'Not an administrator',
            'own_status' => 'You cannot change your own administrator status.',
            'admin_updated' => 'Administrator status of :name updated.',
            'table' => [
                'columns' => [
                    'name' => 'Name',
                    'email' => 'Email',
                    'provider' => 'Signs in with',
                    'administrator' => 'Administrator',
                ],
                'empty' => 'No users found.',
            ],
        ],
        'workspaces' => [
            'title' => 'Workspaces',
            'description' => 'Every workspace of the application.',
            'search' => 'Search by name or member',
            'personal_of' => 'Personal workspace of :name',
            'table' => [
                'columns' => [
                    'name' => 'Name',
                    'members' => 'Members',
                    'created' => 'Created',
                ],
                'empty' => 'No workspaces found.',
            ],
        ],
    ],
];
