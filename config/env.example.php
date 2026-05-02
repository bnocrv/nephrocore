<?php
/**
 * NephroCore - Example environment configuration.
 *
 * Copy this file to config/env.php when you need centralized environment
 * metadata for deploy automation or production hardening.
 */

declare(strict_types=1);

return [
    'APP_ENV' => 'local',
    'APP_DEBUG' => true,

    'DB_HOST' => '127.0.0.1',
    'DB_NAME' => 'nephrocore',
    'DB_USER' => 'root',
    'DB_PASS' => '',

    'BASE_URL' => 'http://localhost/nephrocore/public',
];
