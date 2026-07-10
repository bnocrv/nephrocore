@php
    $mvpMode = config('nephrocore.system.mvp_mode');
    $allMetrics = $executiveMetrics
        ->merge($complementaryMetrics)
        ->unique('key')
        ->values();

    $metricByKey = $allMetrics->keyBy('key');
    $metricRoute = function (array $metric): string {
        $routes = [
            'operations_panel_status' => 'operations.realtime-panel.index',
            'patients' => 'clinical.patients.index',
            'critical_patients' => 'clinical.patients.index',
            'clinical_alerts' => 'clinical.patients.index',
            'exam_critical' => 'clinical.patients.index',
            'exam_pending' => 'clinical.patients.index',
            'medical_appointments_today' => 'clinical.appointments.index',
            'medical_in_progress' => 'clinical.appointments.index',
            'hd_sessions_today' => 'dialysis.sessions.index',
            'hd_patients_today' => 'dialysis.sessions.index',
            'hd_sessions_scheduled_today' => 'dialysis.sessions.index',
            'hd_sessions_in_progress' => 'dialysis.room-dashboard.index',
            'hd_sessions_completed_today' => 'dialysis.sessions.index',
            'hd_monitoring_open_alerts' => 'dialysis.monitoring.alerts.index',
            'hd_monitoring_critical_alerts' => 'dialysis.monitoring.alerts.index',
            'nursing_checklists_pending' => 'clinical.nursing.checklists.runs.index',
            'inventory_low_stock' => 'inventory.alerts.index',
            'inventory_expiring_batches' => 'inventory.batches.index',
            'inventory_open_recalls' => 'inventory.recalls.index',
            'inventory_quarantined_batches' => 'inventory.safety.dashboard',
            'inventory_safety_blocks' => 'inventory.safety.blocks',
            'purchase_pending_orders' => 'purchases.orders.index',
            'purchase_late_orders' => 'purchases.orders.index',
            'pharmacy_pending_reviews' => 'pharmacy.reviews.index',
            'pharmacy_pending_dispensations' => 'pharmacy.dispensations.index',
            'financial_overdue' => 'financial.transactions.index',
            'financial_operational_balance' => 'financial.dashboard',
            'financial_monthly_revenue' => 'financial.dashboard',
            'sus_pending_sessions' => 'sus.apacs.index',
            'sus_open_glosses' => 'sus.glosses.index',
            'insurance_billing_open_batches' => 'insurance-billing.batches.index',
            'scheduling_open_conflicts' => 'scheduling.index',
            'scheduling_critical_conflicts' => 'scheduling.index',
            'notifications' => 'notifications.index',
            'security' => 'administration.security.index',
            'admin_sessions' => 'administration.sessions.index',
        ];

        $name = $routes[$metric['key']] ?? null;

        return $name && Route::has($name) ? route($name) : route('home');
    };

    $metricKeys = function (array $keys) use ($metricByKey): \Illuminate\Support\Collection {
        return collect($keys)
            ->map(fn (string $key) => $metricByKey->get($key))
            ->filter()
            ->values();
    };

    $nowQueue = $metricKeys([
        'hd_sessions_in_progress',
        'hd_sessions_scheduled_today',
        'hd_sessions_completed_today',
        'hd_sessions_today',
        'medical_appointments_today',
        'medical_in_progress',
        'operations_panel_status',
        'nursing_checklists_pending',
    ]);

    $riskQueue = $metricKeys([
        'hd_monitoring_critical_alerts',
        'clinical_alerts',
        'critical_patients',
        'exam_critical',
        'inventory_low_stock',
        'inventory_expiring_batches',
        'inventory_open_recalls',
        'financial_overdue',
        'sus_open_glosses',
        'scheduling_critical_conflicts',
    ]);

    $billingQueue = $metricKeys([
        'sus_pending_sessions',
        'sus_open_glosses',
        'insurance_billing_open_batches',
        'financial_overdue',
        'financial_operational_balance',
        'financial_monthly_revenue',
    ]);

    $workflowGroups = [
        'Atendimento' => [
            ['label' => 'Pacientes', 'icon' => 'users', 'route' => 'clinical.patients.index', 'permission' => 'patients.view'],
            ['label' => 'Agenda', 'icon' => 'calendar-days', 'route' => 'clinical.appointments.index', 'permission' => 'medical_appointments.view'],
            ['label' => 'Protocolos', 'icon' => 'clipboard-check', 'route' => 'clinical-protocols.dashboard', 'permission' => 'clinical_protocols.view'],
        ],
        'Hemodiálise' => [
            ['label' => 'Sala HD', 'icon' => 'activity', 'route' => 'dialysis.room-dashboard.index', 'permission' => 'dialysis_room_dashboard.view'],
            ['label' => 'Sessões', 'icon' => 'heart-pulse', 'route' => 'dialysis.sessions.index', 'permission' => 'hemodialysis_sessions.view'],
            ['label' => 'Monitorização', 'icon' => 'monitor-dot', 'route' => 'dialysis.monitoring.index', 'permission' => 'hemodialysis_monitoring.view'],
        ],
        'Suprimentos' => [
            ['label' => 'Estoque', 'icon' => 'package', 'route' => 'inventory.dashboard', 'permission' => 'inventory.view'],
            ['label' => 'Alertas', 'icon' => 'package-x', 'route' => 'inventory.alerts.index', 'permission' => 'inventory_alerts.view'],
            ['label' => 'Compras', 'icon' => 'shopping-cart', 'route' => 'purchases.dashboard', 'permission' => 'purchases.view'],
        ],
        'Receita' => [
            ['label' => 'SUS', 'icon' => 'receipt', 'route' => 'sus.dashboard', 'permission' => 'sus.dashboard'],
            ['label' => 'Convênios', 'icon' => 'file-text', 'route' => 'insurance-billing.dashboard', 'permission' => 'insurance_billing.dashboard'],
            ['label' => 'Financeiro', 'icon' => 'wallet', 'route' => 'financial.dashboard', 'permission' => 'financial.dashboard'],
        ],
    ];

    $visibleActions = $quickActions
        ->where('available', true)
        ->reject(fn (array $action): bool => $action['href'] === '#')
        ->when($mvpMode, fn ($actions) => $actions->filter(fn (array $action): bool => in_array($action['label'], [
            'Gerenciar usuários',
            'Novo paciente',
            'Nova sessão HD',
            'Dashboard Sala HD',
            'Painel operacional',
            'Entrada de estoque',
        ], true)))
        ->take(6);

    $statusByLabel = $operationalStatus->keyBy('label');
    $primaryKeys = $mvpMode ? [
        'patients',
        'medical_appointments_today',
        'hd_sessions_scheduled_today',
        'hd_sessions_in_progress',
        'inventory_low_stock',
        'clinical_alerts',
        'nursing_checklists_pending',
        'security',
    ] : [
        'patients',
        'hd_patients_today',
        'hd_sessions_scheduled_today',
        'hd_sessions_in_progress',
        'hd_sessions_completed_today',
        'clinical_alerts',
        'exam_pending',
        'dialysis_expired_prescriptions',
    ];

    $primaryCards = $metricKeys($primaryKeys)->whenEmpty(fn () => $executiveMetrics->take(4));

    $dailyToday = $metricKeys([
        'medical_appointments_today',
        'hd_sessions_today',
        'hd_sessions_scheduled_today',
        'hd_patients_today',
        'roster_shifts_today',
    ])->take(4);

    $dailyNow = $metricKeys([
        'hd_sessions_in_progress',
        'medical_in_progress',
        'hd_machines_in_use',
        'roster_on_duty',
        'operations_panel_status',
    ])->take(4);

    $dailyAttention = $metricKeys([
        'hd_monitoring_critical_alerts',
        'hd_monitoring_open_alerts',
        'clinical_alerts',
        'critical_patients',
        'exam_critical',
        'nursing_checklists_blocked',
        'inventory_low_stock',
        'inventory_expiring_batches',
        'scheduling_critical_conflicts',
        'financial_overdue',
    ])->take(5);

    $dailyNextActions = collect([
        ['label' => 'Abrir sala HD', 'description' => 'Ver sessões em andamento, alertas e ocupação.', 'route' => 'dialysis.room-dashboard.index', 'permission' => 'dialysis_room_dashboard.view', 'icon' => 'activity'],
        ['label' => 'Revisar agenda do dia', 'description' => 'Checar consultas, sessões previstas e conflitos.', 'route' => 'clinical.appointments.index', 'permission' => 'medical_appointments.view', 'icon' => 'calendar-days'],
        ['label' => 'Atender alertas clínicos', 'description' => 'Priorizar pacientes críticos e exames sinalizados.', 'route' => 'clinical.patients.index', 'permission' => 'clinical.view', 'icon' => 'stethoscope'],
        ['label' => 'Liberar estoque crítico', 'description' => 'Resolver itens abaixo do mínimo, vencimentos e recall.', 'route' => 'inventory.alerts.index', 'permission' => 'inventory_alerts.view', 'icon' => 'package-x'],
        ['label' => 'Resolver conflitos', 'description' => 'Tratar conflitos bloqueantes antes do turno avançar.', 'route' => 'scheduling.index', 'permission' => 'scheduling_conflicts.view', 'icon' => 'calendar-x'],
        ['label' => 'Conferir faturamento', 'description' => 'Ver pendências financeiras, SUS ou convênios.', 'route' => 'financial.dashboard', 'permission' => 'financial.dashboard', 'icon' => 'receipt'],
    ])->filter(fn (array $action): bool => Route::has($action['route']) && (auth()->user()?->hasPermission($action['permission']) ?? false))->take(4);

    if ($mvpMode) {
        $workflowGroups = [
            'Comece aqui' => [
                ['label' => 'Guia da demo', 'icon' => 'presentation', 'route' => 'demo-guide', 'permission' => 'dashboard.view'],
                ['label' => 'Pacientes', 'icon' => 'users', 'route' => 'clinical.patients.index', 'permission' => 'patients.view'],
                ['label' => 'Agenda', 'icon' => 'calendar-days', 'route' => 'clinical.appointments.index', 'permission' => 'medical_appointments.view'],
            ],
            'Rotina renal' => [
                ['label' => 'Sala HD', 'icon' => 'heart-pulse', 'route' => 'dialysis.room-dashboard.index', 'permission' => 'dialysis_room_dashboard.view'],
                ['label' => 'Sessões', 'icon' => 'activity', 'route' => 'dialysis.sessions.index', 'permission' => 'hemodialysis_sessions.view'],
                ['label' => 'Estoque', 'icon' => 'package', 'route' => 'inventory.dashboard', 'permission' => 'inventory.view'],
            ],
            'Gestão' => [
                ['label' => 'Unidades', 'icon' => 'building-2', 'route' => 'administration.units.index', 'permission' => 'units.view'],
                ['label' => 'Usuários', 'icon' => 'users-round', 'route' => 'administration.users.index', 'permission' => 'users.view'],
                ['label' => 'Auditoria', 'icon' => 'shield-check', 'route' => 'compliance.index', 'permission' => 'compliance.dashboard.view'],
            ],
        ];
    }

    $onboardingSteps = collect([
        ['label' => 'Configurar unidade', 'description' => 'Organizacao, clinica e unidade prontas para a demo.', 'route' => 'administration.units.index', 'permission' => 'units.view', 'icon' => 'building-2'],
        ['label' => 'Cadastrar equipe', 'description' => 'Usuarios e profissionais com perfis claros.', 'route' => 'administration.users.index', 'permission' => 'users.view', 'icon' => 'users-round'],
        ['label' => 'Abrir pacientes', 'description' => 'Cadastro e perfil do paciente como centro do fluxo.', 'route' => 'clinical.patients.index', 'permission' => 'patients.view', 'icon' => 'users'],
        ['label' => 'Ver agenda', 'description' => 'Atendimentos do dia e status operacional.', 'route' => 'clinical.appointments.index', 'permission' => 'medical_appointments.view', 'icon' => 'calendar-days'],
        ['label' => 'Abrir sala HD', 'description' => 'Sessao, maquina, estacao e intercorrencias.', 'route' => 'dialysis.room-dashboard.index', 'permission' => 'dialysis_room_dashboard.view', 'icon' => 'heart-pulse'],
        ['label' => 'Revisar estoque', 'description' => 'Itens, lotes, validade e alertas basicos.', 'route' => 'inventory.dashboard', 'permission' => 'inventory.view', 'icon' => 'package'],
    ])->filter(fn (array $step): bool => Route::has($step['route']) && (auth()->user()?->hasPermission($step['permission']) ?? false));
@endphp

<x-layouts.app title="Central de Operação" active="dashboard" :breadcrumbs="[['label' => 'Central de Operação']]">
    <div class="space-y-5">
        <div class="sr-only">
            Painel executivo
            Mapa de Módulos
            @foreach ($moduleCards as $module)
                {{ $module['title'] }}
            @endforeach
            @foreach ($alerts as $alert)
                {{ $alert['title'] }}
            @endforeach
        </div>

        <section class="rounded-[var(--nc-radius-lg)] border border-[var(--nc-border)] bg-[linear-gradient(135deg,#ffffff_0%,#fbfdfc_58%,#ecfdf5_100%)] p-5 shadow-[var(--nc-shadow-sm)]">
            <div class="grid gap-5 xl:grid-cols-[1fr_420px]">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge variant="success" dot>Operação online</x-ui.badge>
                        <x-ui.badge variant="neutral">{{ $profileSummary['environment'] }}</x-ui.badge>
                        @if ($mvpMode)
                            <x-ui.badge variant="primary">MVP SaaS</x-ui.badge>
                        @endif
                    </div>
                    <h1 class="mt-3 text-2xl font-semibold tracking-normal text-slate-950">Central de Operação</h1>
                    <p class="mt-1 max-w-4xl text-sm leading-6 text-slate-500">
                        @if ($mvpMode)
                            Visão enxuta para vender o fluxo básico: administração, pacientes, agenda, hemodiálise, estoque e auditoria. Atualizado em {{ $profileSummary['generatedAt'] }}.
                        @else
                            {{ $profileSummary['headline'] }} Atualizado em {{ $profileSummary['generatedAt'] }}.
                        @endif
                    </p>

                    @if ($visibleActions->isNotEmpty())
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($visibleActions as $action)
                                <x-ui.button :href="$action['href']" variant="{{ $loop->first ? 'primary' : 'secondary' }}" size="sm" :icon="$action['icon']">
                                    {{ $action['label'] }}
                                </x-ui.button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="grid gap-2 sm:grid-cols-3 xl:grid-cols-1">
                    <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white/78 p-3 shadow-[var(--nc-shadow-xs)]">
                        <p class="text-xs font-semibold uppercase text-slate-500">Unidade / perfil</p>
                        <p class="mt-1 truncate font-semibold text-slate-950">{{ $profileSummary['role'] }}</p>
                    </div>
                    <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white/78 p-3 shadow-[var(--nc-shadow-xs)]">
                        <p class="text-xs font-semibold uppercase text-slate-500">Usuário</p>
                        <p class="mt-1 truncate font-semibold text-slate-950">{{ $profileSummary['name'] }}</p>
                    </div>
                    <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white/78 p-3 shadow-[var(--nc-shadow-xs)]">
                        <p class="text-xs font-semibold uppercase text-slate-500">Sessões ativas</p>
                        <p class="mt-1 font-semibold text-slate-950">{{ $securitySnapshot['activeSessions'] }}</p>
                    </div>
                </div>
            </div>
        </section>

        @if ($mvpMode && $onboardingSteps->isNotEmpty())
            <section class="grid gap-5 xl:grid-cols-[1fr_360px]">
                <x-ui.card title="Checklist da primeira demo" subtitle="Siga esta ordem para apresentar o NephroCore sem abrir modulos avancados cedo demais." padding="p-4">
                    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($onboardingSteps as $step)
                            <a href="{{ route($step['route']) }}" class="group rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50 p-3 hover:border-blue-200 hover:bg-white">
                                <div class="flex items-start gap-3">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-[var(--nc-radius-sm)] bg-white text-blue-700 ring-1 ring-blue-100">
                                        <x-ui.icon :name="$step['icon']" size="16" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-bold text-slate-950 group-hover:text-blue-700">{{ $step['label'] }}</span>
                                        <span class="mt-1 block text-xs leading-5 text-slate-500">{{ $step['description'] }}</span>
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </x-ui.card>

                <x-ui.card title="Roteiro comercial" padding="p-4">
                    <p class="text-sm leading-6 text-slate-500">
                        Use o guia para conduzir a conversa: mostre valor rapido, evite prometer homologacoes e deixe SUS, TISS, TDMS e ICP-Brasil como expansao.
                    </p>
                    <x-ui.button class="mt-4" href="{{ route('demo-guide') }}" icon="presentation">Abrir guia da demo</x-ui.button>
                </x-ui.card>
            </section>
        @endif

        <section aria-label="Operação diária" class="rounded-[var(--nc-radius-lg)] border border-slate-200 bg-white p-4 shadow-[var(--nc-shadow-sm)]">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase text-blue-700">Modo operação diária</p>
                    <h2 class="mt-1 text-lg font-semibold tracking-normal text-slate-950">Hoje, agora e o que precisa de ação</h2>
                </div>
                <p class="max-w-2xl text-sm leading-6 text-slate-500">
                    Uma leitura curta para o turno: agenda do dia, operação em andamento, pendências críticas e caminhos diretos para agir.
                </p>
            </div>

            <div class="mt-4 grid gap-4 xl:grid-cols-[1fr_1fr_1.15fr_1.15fr]">
                <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50/70 p-3">
                    <div class="flex items-center gap-2">
                        <span class="flex size-8 items-center justify-center rounded-[var(--nc-radius-sm)] bg-white text-blue-700 ring-1 ring-blue-100">
                            <x-ui.icon name="calendar-days" size="16" />
                        </span>
                        <p class="text-sm font-bold text-slate-950">Hoje</p>
                    </div>
                    <div class="mt-3 divide-y divide-slate-200/70">
                        @forelse ($dailyToday as $metric)
                            <a href="{{ $metricRoute($metric) }}" class="group flex items-center gap-3 py-2 first:pt-0 last:pb-0">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-xs font-semibold text-slate-700 group-hover:text-blue-700">{{ $metric['title'] }}</span>
                                    <span class="block truncate text-xs text-slate-500">{{ $metric['variation'] }}</span>
                                </span>
                                <strong class="text-lg text-slate-950">{{ $metric['value'] }}</strong>
                            </a>
                        @empty
                            <p class="mt-3 text-sm text-slate-500">Sem agenda visível para seu perfil.</p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50/70 p-3">
                    <div class="flex items-center gap-2">
                        <span class="flex size-8 items-center justify-center rounded-[var(--nc-radius-sm)] bg-white text-emerald-700 ring-1 ring-emerald-100">
                            <x-ui.icon name="activity" size="16" />
                        </span>
                        <p class="text-sm font-bold text-slate-950">Agora</p>
                    </div>
                    <div class="mt-3 divide-y divide-slate-200/70">
                        @forelse ($dailyNow as $metric)
                            <a href="{{ $metricRoute($metric) }}" class="group flex items-center gap-3 py-2 first:pt-0 last:pb-0">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-xs font-semibold text-slate-700 group-hover:text-blue-700">{{ $metric['title'] }}</span>
                                    <span class="block truncate text-xs text-slate-500">{{ $metric['variation'] }}</span>
                                </span>
                                <strong class="text-lg text-slate-950">{{ $metric['value'] }}</strong>
                            </a>
                        @empty
                            <p class="mt-3 text-sm text-slate-500">Sem operação em tempo real para seu perfil.</p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-[var(--nc-radius-sm)] border border-amber-200 bg-amber-50/70 p-3">
                    <div class="flex items-center gap-2">
                        <span class="flex size-8 items-center justify-center rounded-[var(--nc-radius-sm)] bg-white text-amber-700 ring-1 ring-amber-100">
                            <x-ui.icon name="shield-alert" size="16" />
                        </span>
                        <p class="text-sm font-bold text-slate-950">Atenção e atrasos</p>
                    </div>
                    <div class="mt-3 grid gap-2">
                        @forelse ($dailyAttention as $metric)
                            <a href="{{ $metricRoute($metric) }}" class="group flex items-center gap-3 rounded-[var(--nc-radius-sm)] bg-white px-3 py-2 ring-1 ring-amber-100 hover:text-blue-700">
                                <x-ui.icon :name="$metric['icon']" size="15" class="text-amber-700" />
                                <span class="min-w-0 flex-1 truncate text-xs font-semibold">{{ $metric['title'] }}</span>
                                <strong class="text-sm text-slate-950">{{ $metric['value'] }}</strong>
                            </a>
                        @empty
                            <p class="text-sm text-slate-500">Nenhuma pendência crítica disponível.</p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-[var(--nc-radius-sm)] border border-blue-200 bg-blue-50/70 p-3">
                    <div class="flex items-center gap-2">
                        <span class="flex size-8 items-center justify-center rounded-[var(--nc-radius-sm)] bg-white text-blue-700 ring-1 ring-blue-100">
                            <x-ui.icon name="list-checks" size="16" />
                        </span>
                        <p class="text-sm font-bold text-slate-950">Próxima ação</p>
                    </div>
                    <div class="mt-3 grid gap-2">
                        @forelse ($dailyNextActions as $action)
                            <a href="{{ route($action['route']) }}" class="group flex items-start gap-3 rounded-[var(--nc-radius-sm)] bg-white p-3 ring-1 ring-blue-100 hover:text-blue-700">
                                <x-ui.icon :name="$action['icon']" size="16" class="mt-0.5 text-blue-700" />
                                <span class="min-w-0">
                                    <span class="block text-xs font-bold">{{ $action['label'] }}</span>
                                    <span class="mt-0.5 block text-xs leading-5 text-slate-500">{{ $action['description'] }}</span>
                                </span>
                            </a>
                        @empty
                            <p class="text-sm text-slate-500">Sem ações rápidas liberadas para seu perfil.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        <section aria-label="Visão do dia" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @forelse ($primaryCards as $metric)
                <a href="{{ $metricRoute($metric) }}" class="block">
                    <x-dashboard.executive-metric-card :metric="$metric" class="h-full p-4" />
                </a>
            @empty
                <x-ui.empty-state icon="layout-dashboard" title="Sem filas liberadas" description="As filas aparecem conforme permissões do perfil." />
            @endforelse
        </section>

        <section class="grid gap-5 xl:grid-cols-[1.1fr_0.9fr]">
            <x-ui.card title="Trabalho de Agora" padding="p-4">
                <div class="divide-y divide-slate-100">
                    @forelse ($nowQueue as $metric)
                        <a href="{{ $metricRoute($metric) }}" class="group flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                            <span class="flex size-9 items-center justify-center rounded-[var(--nc-radius-sm)] bg-blue-50 text-blue-700 ring-1 ring-blue-100">
                                <x-ui.icon :name="$metric['icon']" size="17" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-slate-950 group-hover:text-blue-700">{{ $metric['title'] }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $metric['description'] }}</span>
                            </span>
                            <span class="text-right">
                                <strong class="block text-xl text-slate-950">{{ $metric['value'] }}</strong>
                                <span class="text-xs font-semibold text-slate-500">{{ $metric['variation'] }}</span>
                            </span>
                            <x-ui.icon name="chevron-right" size="16" class="text-slate-300 group-hover:text-blue-700" />
                        </a>
                    @empty
                        <x-ui.empty-state icon="calendar-days" title="Sem trabalho imediato" description="Nenhuma fila operacional está disponível para seu perfil agora." />
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card title="Riscos com Ação" padding="p-4">
                <div class="space-y-2">
                    @forelse ($riskQueue->take(7) as $metric)
                        <a href="{{ $metricRoute($metric) }}" class="group flex items-center gap-3 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50/70 p-3 hover:border-blue-200 hover:bg-white">
                            <span class="flex size-8 items-center justify-center rounded-[var(--nc-radius-sm)] bg-white text-slate-700 ring-1 ring-slate-100">
                                <x-ui.icon :name="$metric['icon']" size="16" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-slate-950 group-hover:text-blue-700">{{ $metric['title'] }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $metric['variation'] }}</span>
                            </span>
                            <strong class="text-lg text-slate-950">{{ $metric['value'] }}</strong>
                        </a>
                    @empty
                        @forelse ($alerts->take(3) as $alert)
                            <x-dashboard.alert-item :alert="$alert" class="p-3" />
                        @empty
                            <x-ui.empty-state icon="shield-check" title="Sem risco visível" description="Nenhuma pendência crítica está disponível para seu perfil." />
                        @endforelse
                    @endforelse
                </div>
            </x-ui.card>
        </section>

        <section class="grid gap-5 {{ $mvpMode ? '' : 'xl:grid-cols-[0.95fr_1.05fr]' }}">
            <x-ui.card title="Fluxos de Trabalho" padding="p-4">
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($workflowGroups as $group => $links)
                        @php
                            $visibleLinks = collect($links)->filter(fn (array $link): bool => auth()->user()?->hasPermission($link['permission']) && Route::has($link['route']));
                        @endphp
                        @if ($visibleLinks->isNotEmpty())
                            <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50/70 p-3">
                                <p class="text-xs font-semibold uppercase text-slate-500">{{ $group }}</p>
                                <div class="mt-3 grid gap-2">
                                    @foreach ($visibleLinks as $link)
                                        <a href="{{ route($link['route']) }}" class="flex items-center gap-2 rounded-[var(--nc-radius-sm)] bg-white px-3 py-2 text-sm font-semibold text-slate-800 ring-1 ring-slate-100 hover:text-blue-700">
                                            <x-ui.icon :name="$link['icon']" size="16" />
                                            <span class="min-w-0 flex-1 truncate">{{ $link['label'] }}</span>
                                            <x-ui.icon name="arrow-up-right" size="14" class="text-slate-300" />
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </x-ui.card>

            @unless ($mvpMode)
                <x-ui.card title="Receita e Pendências" padding="p-4">
                    <div class="divide-y divide-slate-100">
                        @forelse ($billingQueue as $metric)
                            <a href="{{ $metricRoute($metric) }}" class="group flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                <span class="flex size-9 items-center justify-center rounded-[var(--nc-radius-sm)] bg-blue-50 text-blue-700 ring-1 ring-blue-100">
                                    <x-ui.icon :name="$metric['icon']" size="17" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-slate-950 group-hover:text-blue-700">{{ $metric['title'] }}</span>
                                    <span class="block truncate text-xs text-slate-500">{{ $metric['description'] }}</span>
                                </span>
                                <strong class="text-lg text-slate-950">{{ $metric['value'] }}</strong>
                            </a>
                        @empty
                            <x-ui.empty-state icon="receipt" title="Sem fila financeira" description="Nenhuma pendência de faturamento está disponível para seu perfil." />
                        @endforelse
                    </div>
                </x-ui.card>
            @endunless
        </section>

        @unless ($mvpMode)
            <section class="grid gap-5 xl:grid-cols-[1fr_0.8fr]">
                <x-ui.card title="Snapshot Clínico" padding="p-4">
                    @if ($clinicalSnapshot->isNotEmpty())
                        <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($clinicalSnapshot->take(9) as $item)
                                <div class="flex items-center gap-3 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-3">
                                    <span class="flex size-8 items-center justify-center rounded-[var(--nc-radius-sm)] bg-blue-50 text-blue-700 ring-1 ring-blue-100">
                                        <x-ui.icon :name="$item['icon']" size="16" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-lg font-semibold text-slate-950">{{ $item['value'] }}</p>
                                        <p class="truncate text-xs font-semibold text-slate-600">{{ $item['label'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <x-ui.empty-state icon="stethoscope" title="Snapshot clínico indisponível" description="Indicadores clínicos aparecem para perfis assistenciais." />
                    @endif
                </x-ui.card>

                <x-ui.card title="Condição do Sistema" padding="p-4">
                    <div class="grid gap-2">
                        @foreach (['Banco de dados', 'Fila', 'Comunicação', 'Sessões ativas'] as $label)
                            @if ($status = $statusByLabel->get($label))
                                <x-dashboard.operational-status-card :status="$status" class="p-3" />
                            @endif
                        @endforeach
                    </div>
                </x-ui.card>
            </section>
        @endunless

        @if (! $mvpMode && $allMetrics->isNotEmpty())
            <details class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4 shadow-sm">
                <summary class="cursor-pointer text-sm font-semibold text-slate-700">
                    Indicadores disponíveis ({{ $allMetrics->count() }})
                </summary>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($allMetrics as $metric)
                        <a href="{{ $metricRoute($metric) }}" class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-600 hover:border-blue-200 hover:text-blue-700">
                            {{ $metric['title'] }}: {{ $metric['value'] }} {{ $metric['key'] === 'notifications' ? 'não lidas' : $metric['variation'] }}
                        </a>
                    @endforeach
                    @foreach ($clinicalSnapshot as $item)
                        <span class="rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                            {{ $item['label'] }}: {{ $item['value'] }}
                        </span>
                    @endforeach
                </div>
            </details>
        @endif
    </div>
</x-layouts.app>
