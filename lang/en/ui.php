<?php

return [
    'common' => [
        'auth' => [
            'sign_in' => 'Sign in',
            'sign_out' => 'Sign out',
            'account_menu' => 'Account menu',
            'cancelled' => 'Sign-in was cancelled.',
            'failed' => 'Sign-in failed. Please try again.',
        ],
        'roles' => [
            'manager' => 'Manager',
            'administrator' => 'Administrator',
        ],
        'locale_switcher' => 'Change language',
        'locales' => [
            'en' => 'English',
            'fr' => 'French',
        ],
        'theme_switcher' => 'Change theme',
        'themes' => [
            'light' => 'Light',
            'dark' => 'Dark',
            'system' => 'System',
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
    'admin' => [
        'users' => [
            'title' => 'Users',
            'description' => 'Change the role of each person who has signed in.',
            'search' => 'Search by name or email',
            'no_role' => 'No role',
            'own_role' => 'You cannot change your own role.',
            'role_updated' => 'Role of :name updated.',
            'table' => [
                'columns' => [
                    'name' => 'Name',
                    'email' => 'Email',
                    'role' => 'Role',
                ],
                'empty' => 'No users found.',
            ],
        ],
    ],
];
