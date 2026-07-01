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

    'tdms' => [
        'token' => env('TDMS_INGEST_TOKEN'),
        'actor_email' => env('TDMS_INGEST_ACTOR_EMAIL', env('APP_ADMIN_EMAIL', 'master@nephrocore.local')),
    ],

    'laboratory' => [
        'default_actor_email' => env('LAB_IMPORT_ACTOR_EMAIL', env('APP_ADMIN_EMAIL', 'master@nephrocore.local')),
    ],

    'digital_signature' => [
        'icp_provider_enabled' => env('ICP_BRASIL_SIGNATURE_ENABLED', false),
        'verifier_url' => env('ICP_BRASIL_VERIFIER_URL', 'https://verificador.iti.gov.br/'),
        'certificate_path' => env('ICP_BRASIL_CERTIFICATE_PATH'),
        'private_key_path' => env('ICP_BRASIL_PRIVATE_KEY_PATH'),
        'private_key_passphrase' => env('ICP_BRASIL_PRIVATE_KEY_PASSPHRASE'),
    ],

];
