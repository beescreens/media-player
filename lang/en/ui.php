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
    'admin' => [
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
    ],
];
