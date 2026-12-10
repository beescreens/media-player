<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'eduid' => [
        'client_id' => env('EDUID_CLIENT_ID'),
        'client_secret' => env('EDUID_CLIENT_SECRET'),
        'redirect' => env('EDUID_REDIRECT_URI', '/auth/eduid/callback'),
        'use_test_idp' => env('EDUID_USE_TEST_IDP', false),
    ],

    'github' => [
        'client_id' => env('GITHUB_CLIENT_ID'),
        'client_secret' => env('GITHUB_CLIENT_SECRET'),
        'redirect' => env('GITHUB_REDIRECT_URI', '/auth/github/callback'),
    ],
];
