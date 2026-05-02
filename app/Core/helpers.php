<?php
/**
 * NephroCore - Funções auxiliares globais.
 *
 * Neste momento usamos apenas helpers simples, sem frameworks.
 */

declare(strict_types=1);

/**
 * Escapa textos antes de exibir no HTML.
 *
 * Isso ajuda a evitar XSS quando valores dinâmicos forem exibidos em tela.
 */
if (!function_exists('e')) {
    function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Gera caminho para arquivos públicos dentro de /public/assets.
 */
if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return 'assets/' . ltrim($path, '/');
    }
}

/**
 * Mascara CPF para reduzir exposição visual quando o dado completo não é necessário.
 */
if (!function_exists('maskCpf')) {
    function maskCpf(?string $cpf): string
    {
        $digits = preg_replace('/\D+/', '', (string) $cpf);
        if (strlen((string) $digits) !== 11) {
            return $cpf ? '***' : '';
        }
        return '***.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-**';
    }
}

/**
 * Mascara e-mail mantendo somente a primeira letra e o dominio.
 */
if (!function_exists('maskEmail')) {
    function maskEmail(?string $email): string
    {
        $email = trim((string) $email);
        if ($email === '' || !str_contains($email, '@')) {
            return $email;
        }
        [$name, $domain] = explode('@', $email, 2);
        return substr($name, 0, 1) . '****@' . $domain;
    }
}

/**
 * Mascara telefone mantendo DDD e ultimos quatro digitos.
 */
if (!function_exists('maskPhone')) {
    function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen((string) $digits) < 10) {
            return $phone ? '*****' : '';
        }
        $ddd = substr($digits, 0, 2);
        $last = substr($digits, -4);
        return '(' . $ddd . ') *****-' . $last;
    }
}
