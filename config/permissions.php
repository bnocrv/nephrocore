<?php
/**
 * NephroCore - Mapa central de permissões.
 *
 * Este arquivo define quais perfis podem ver/acessar cada área.
 * O menu e as páginas usam estas mesmas regras para evitar divergência.
 */

declare(strict_types=1);

return [
    'dashboard' => [
        'label' => 'Dashboard',
        'url' => 'dashboard.php',
        'roles' => ['admin', 'medico', 'enfermeiro', 'recepcao', 'financeiro', 'estoque'],
    ],
    'users' => [
        'label' => 'Usuários',
        'url' => 'users.php',
        'roles' => ['admin'],
    ],
    'patients' => [
        'label' => 'Pacientes',
        'url' => 'patients.php',
        'roles' => ['admin', 'medico', 'enfermeiro', 'recepcao'],
    ],
    'dialysis_sessions' => [
        'label' => 'Sessões de Diálise',
        'url' => 'dialysis-sessions.php',
        'roles' => ['admin', 'medico', 'enfermeiro'],
    ],
    'medical_records' => [
        'label' => 'Prontuário',
        'url' => 'medical-records.php',
        'roles' => ['admin', 'medico', 'enfermeiro'],
    ],
    'live_panel' => [
        'label' => 'Painel ao Vivo',
        'url' => 'live-panel.php',
        'roles' => ['admin', 'medico', 'enfermeiro'],
    ],
    'stock' => [
        'label' => 'Estoque',
        'url' => 'stock.php',
        'roles' => ['admin', 'estoque', 'enfermeiro', 'medico'],
    ],
    'finance' => [
        'label' => 'Financeiro',
        'url' => 'finance.php',
        'roles' => ['admin', 'financeiro'],
    ],
    'reports' => [
        'label' => 'Relatórios',
        'url' => 'reports.php',
        'roles' => ['admin', 'medico', 'enfermeiro', 'financeiro', 'estoque'],
    ],
    'notifications' => [
        'label' => 'Notificações',
        'url' => 'notifications.php',
        'roles' => ['admin', 'medico', 'enfermeiro', 'recepcao', 'financeiro', 'estoque'],
    ],
    'privacy' => [
        'label' => 'LGPD',
        'url' => 'privacy.php',
        'roles' => ['admin'],
    ],
    'api_tokens' => [
        'label' => 'API REST',
        'url' => 'api-tokens.php',
        'roles' => ['admin'],
    ],
    'settings' => [
        'label' => 'Configurações',
        'url' => 'settings.php',
        'roles' => ['admin'],
    ],
    'schedule' => [
        'label' => 'Agenda',
        'url' => 'schedule.php',
        'roles' => ['admin', 'recepcao', 'enfermeiro', 'medico'],
    ],
];
