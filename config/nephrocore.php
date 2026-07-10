<?php

return [
    'system' => [
        'name' => env('APP_NAME', 'NephroCore'),
        'environment_label' => env('NEPHROCORE_ENVIRONMENT_LABEL', strtoupper(env('APP_ENV', 'local'))),
        'demo_mode' => (bool) env('NEPHROCORE_DEMO_MODE', false),
        'mvp_mode' => (bool) env('NEPHROCORE_MVP_MODE', false),
    ],

    'master' => [
        'email' => env('NEPHROCORE_MASTER_EMAIL', env('MASTER_USER_EMAIL', 'master@nephrocore.local')),
        'name' => env('NEPHROCORE_MASTER_NAME', env('MASTER_USER_NAME', 'NephroCore Master')),
    ],

    'security' => [
        'require_password_confirmation' => (bool) env('NEPHROCORE_REQUIRE_PASSWORD_CONFIRMATION', true),
        'protected_roles' => ['master'],
        'protected_permissions' => [
            'master.protect',
            'permissions.manage',
            'security.manage',
            'users.delete',
            'users.deactivate',
            'users.force_logout',
            'users.reset_password',
        ],
        'session_monitoring' => true,
        'force_logout_enabled' => (bool) env('NEPHROCORE_FORCE_LOGOUT_ENABLED', true),
    ],
];
