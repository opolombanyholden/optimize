<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Assistant OptimiZe : recours à Claude quand le moteur local ne comprend pas (à la demande de l'utilisateur)
    // OKULA : chaque utilisateur peut connecter son propre compte Claude ou ChatGPT (clé API)
    'okula' => [
        'connexions_personnelles' => (bool) env('OKULA_CONNEXIONS_PERSONNELLES', true),
    ],

    'anthropic' => [
        'cle'    => env('ANTHROPIC_API_KEY'),
        'modele' => env('ASSISTANT_MODELE', 'claude-sonnet-5-5'),
        'max_par_heure' => (int) env('ASSISTANT_CLAUDE_MAX_HEURE', 30),   // par utilisateur
    ],


    // Notifications push (application installable) : clés VAPID générées par « php artisan push:cles »
    'webpush' => [
        'public' => env('VAPID_PUBLIC_KEY'),
        'private' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', env('APP_URL')),
    ],

];
