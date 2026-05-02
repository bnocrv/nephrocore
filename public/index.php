<?php
/**
 * NephroCore - Entrada publica principal.
 *
 * Redireciona para o dashboard protegido. Se o usuário não estiver logado,
 * o middleware do dashboard enviara para login.php.
 */

declare(strict_types=1);

header('Location: dashboard.php');
exit;
