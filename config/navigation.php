<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Navegacao administrativa
    |--------------------------------------------------------------------------
    |
    | Cada item declara apenas metadados visuais e permissao. A decisao final
    | continua centralizada no model User, mantendo regra pesada fora da view.
    |
    */
    [
        'label' => 'Principal',
        'items' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'permission' => null, 'token' => 'DA'],
        ],
    ],
    [
        'label' => 'Atendimento',
        'items' => [
            ['label' => 'Pacientes', 'route' => 'admin.base.patients.index', 'permission' => 'patients.view', 'token' => 'PA'],
            ['label' => 'Prontuario', 'route' => 'admin.clinical.medical-records.index', 'permission' => 'clinical_records.view', 'token' => 'PR'],
            ['label' => 'Sessoes de Dialise', 'route' => 'admin.dialysis.sessions.index', 'permission' => 'sessions.view', 'token' => 'SD'],
            ['label' => 'Prescricoes', 'route' => 'admin.clinical.prescriptions.index', 'permission' => 'prescriptions.manage', 'token' => 'PE'],
            ['label' => 'Exames', 'route' => 'admin.clinical.exams.index', 'permission' => 'clinical_records.view', 'token' => 'EX'],
        ],
    ],
    [
        'label' => 'Operacao',
        'items' => [
            ['label' => 'Estoque', 'route' => 'admin.inventory.products.index', 'permission' => 'stock.view', 'token' => 'ES'],
            ['label' => 'Equipamentos', 'route' => 'admin.base.equipment.index', 'permission' => 'base_registries.view', 'token' => 'EQ'],
            ['label' => 'Financeiro', 'route' => 'admin.finance.accounts-receivable.index', 'permission' => 'billing.view', 'token' => 'FI'],
            ['label' => 'Faturamento', 'route' => 'admin.finance.billings.index', 'permission' => 'billing.view', 'token' => 'FT'],
            ['label' => 'Relatorios', 'route' => 'admin.reports.administrative', 'permission' => 'reports.view', 'token' => 'RE'],
        ],
    ],
    [
        'label' => 'Administracao',
        'items' => [
            ['label' => 'Usuarios', 'route' => 'admin.security.users.index', 'permission' => 'users.view', 'token' => 'US'],
            ['label' => 'Permissoes', 'route' => 'admin.security.roles.index', 'permission' => 'roles.view', 'token' => 'PE'],
            ['label' => 'Configuracoes', 'route' => 'admin.security.roles.index', 'permission' => 'roles.view', 'token' => 'CO'],
            ['label' => 'Cadastros Base', 'route' => 'admin.base.employees.index', 'permission' => 'base_registries.view', 'token' => 'CB'],
        ],
    ],
];
