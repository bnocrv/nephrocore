<?php
/**
 * NephroCore - Logger simples da aplicacao.
 */

declare(strict_types=1);

class Logger
{
    public static function error(string $message, array $context = []): void
    {
        self::write('app.log', 'ERROR', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('app.log', 'INFO', $message, $context);
    }

    public static function security(string $message, array $context = []): void
    {
        self::write('security.log', 'SECURITY', $message, $context);
    }

    public static function database(string $message, array $context = []): void
    {
        self::write('database.log', 'DATABASE', $message, $context);
    }

    private static function write(string $file, string $level, string $message, array $context): void
    {
        $basePath = dirname(__DIR__, 2);
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $level . ': ' . $message;

        if ($context !== []) {
            $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        error_log($line . PHP_EOL, 3, $basePath . '/logs/' . $file);
    }
}