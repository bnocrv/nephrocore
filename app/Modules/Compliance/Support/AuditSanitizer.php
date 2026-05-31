<?php

namespace App\Modules\Compliance\Support;

class AuditSanitizer
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'remember_token',
        'two_factor_secret',
        'recovery_codes',
        'token',
        'tokens',
        'secret',
        'secrets',
    ];

    public static function clean(array $values): array
    {
        return collect($values)->mapWithKeys(function ($value, string|int $key): array {
            if (is_string($key) && self::isSensitive($key)) {
                return [$key => '[REDACTED]'];
            }

            if (is_array($value)) {
                return [$key => self::clean($value)];
            }

            return [$key => $value];
        })->all();
    }

    public static function isSensitive(string $key): bool
    {
        $normalized = str($key)->lower()->toString();

        return collect(self::SENSITIVE_KEYS)->contains(fn (string $sensitive): bool => str_contains($normalized, $sensitive));
    }
}
