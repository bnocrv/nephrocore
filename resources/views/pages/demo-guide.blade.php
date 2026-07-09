@php
    $steps = [
        [
            'title' => 'Entrar como administrador',
            'goal' => 'Mostrar profissionalismo, seguranca e visao imediata da clinica.',
            'route' => 'home',
            'button' => 'Abrir central',
            'icon' => 'layout-dashboard',
            'talk' => 'O administrador entra e ja ve pacientes, sessoes de hoje, pendencias e alertas.',
        ],
        [
            'title' => 'Configurar a clinica',
            'goal' => 'Mostrar que o SaaS organiza unidade, equipe e acessos.',
            'route' => Route::has('administration.units.index') ? 'administration.units.index' : 'administration.users.index',
            'button' => 'Abrir administracao',
            'icon' => 'building-2',
            'talk' => 'Cada clinica pode organizar unidade, profissionais e permissoes por perfil.',
        ],
        [
            'title' => 'Cadastrar ou abrir paciente',
            'goal' => 'Mostrar o valor central: uma ficha unica e facil de consultar.',
            'route' => 'clinical.patients.index',
            'button' => 'Abrir pacientes',
            'icon' => 'users',
            'talk' => 'O paciente deixa de ficar espalhado entre planilhas, papeis e sistemas isolados.',
        ],
        [
            'title' => 'Mostrar agenda',
            'goal' => 'Mostrar a rotina diaria da equipe.',
            'route' => 'clinical.appointments.index',
            'button' => 'Abrir agenda',
            'icon' => 'calendar-days',
            'talk' => 'A equipe sabe o que acontece hoje e acompanha status de atendimento.',
        ],
        [
            'title' => 'Mostrar sala de hemodialise',
            'goal' => 'Mostrar o diferencial renal do produto.',
            'route' => 'dialysis.room-dashboard.index',
            'button' => 'Abrir sala HD',
            'icon' => 'heart-pulse',
            'talk' => 'A clinica acompanha paciente, maquina, estacao, sessao e intercorrencias.',
        ],
        [
            'title' => 'Mostrar estoque basico',
            'goal' => 'Mostrar controle de insumos, lotes e validade.',
            'route' => 'inventory.dashboard',
            'button' => 'Abrir estoque',
            'icon' => 'package',
            'talk' => 'O sistema ajuda a evitar falta, vencimento e perda de insumo critico.',
        ],
        [
            'title' => 'Fechar com gestao e auditoria',
            'goal' => 'Mostrar confianca, rastreabilidade e decisao gerencial.',
            'route' => 'compliance.index',
            'button' => 'Abrir auditoria',
            'icon' => 'shield-check',
            'talk' => 'A gestao acompanha dados e cada acao importante fica registrada.',
        ],
    ];

    $plans = [
        ['name' => 'Essencial', 'target' => 'Clinica pequena', 'features' => 'Pacientes, agenda, dashboard, usuarios e relatorios basicos'],
        ['name' => 'Renal HD', 'target' => 'Clinica com hemodialise', 'features' => 'Essencial + sala HD, sessoes, maquinas, checklists e estoque basico'],
        ['name' => 'Gestao Plus', 'target' => 'Clinica crescendo', 'features' => 'Renal HD + faturamento, financeiro, auditoria avancada e portal'],
        ['name' => 'Enterprise', 'target' => 'Rede ou clinica complexa', 'features' => 'Integracoes, homologacoes, TDMS, laboratorio e customizacoes'],
    ];
@endphp

<x-layouts.app title="Guia da Demo SaaS" active="demo-guide" :breadcrumbs="[['label' => 'Guia da Demo SaaS']]">
    <div class="space-y-5">
        <section class="rounded-[var(--nc-radius-lg)] border border-[var(--nc-border)] bg-white p-5 shadow-[var(--nc-shadow-sm)]">
            <div class="grid gap-5 lg:grid-cols-[1fr_340px]">
                <div>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.badge variant="primary" dot>MVP SaaS</x-ui.badge>
                        <x-ui.badge variant="neutral">Clinica pequena</x-ui.badge>
                    </div>
                    <h2 class="mt-3 text-2xl font-bold tracking-normal text-slate-950">Roteiro para vender sem mostrar complexidade demais</h2>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">
                        Use esta sequencia para apresentar o NephroCore como SaaS funcional: administracao, pacientes, agenda, hemodialise, estoque e auditoria. Os modulos avancados ficam como expansao.
                    </p>
                </div>
                <div class="rounded-[var(--nc-radius-md)] border border-blue-100 bg-blue-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-blue-800">Frase de venda</p>
                    <p class="mt-2 text-sm leading-6 text-blue-950">
                        O NephroCore organiza a rotina basica da clinica renal em uma plataforma simples, segura e preparada para crescer.
                    </p>
                </div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            @foreach ($steps as $index => $step)
                @php
                    $canOpen = Route::has($step['route']);
                @endphp
                <x-ui.card padding="p-4" class="h-full">
                    <div class="flex gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-[var(--nc-radius-sm)] bg-blue-50 text-blue-700 ring-1 ring-blue-100">
                            <x-ui.icon :name="$step['icon']" size="18" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Passo {{ $index + 1 }}</p>
                            <h3 class="mt-1 text-base font-bold text-slate-950">{{ $step['title'] }}</h3>
                            <p class="mt-1 text-sm leading-6 text-slate-500">{{ $step['goal'] }}</p>
                            <div class="mt-3 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50 p-3">
                                <p class="text-xs font-bold uppercase text-slate-500">Fala sugerida</p>
                                <p class="mt-1 text-sm leading-6 text-slate-700">{{ $step['talk'] }}</p>
                            </div>
                            @if ($canOpen)
                                <x-ui.button class="mt-3" size="sm" :href="route($step['route'])" :icon="$step['icon']">
                                    {{ $step['button'] }}
                                </x-ui.button>
                            @endif
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </section>

        <section class="grid gap-5 xl:grid-cols-[1fr_0.9fr]">
            <x-ui.card title="O que vender agora" padding="p-4">
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach (['Dashboard administrativo', 'Pacientes', 'Agenda', 'Hemodialise basica', 'Usuarios e equipe', 'Estoque basico', 'Relatorios simples', 'Auditoria'] as $item)
                        <div class="flex items-center gap-2 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50 p-3 text-sm font-semibold text-slate-800">
                            <x-ui.icon name="check-circle" size="16" class="text-emerald-700" />
                            <span>{{ $item }}</span>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="O que deixar como roadmap" padding="p-4">
                <div class="flex flex-wrap gap-2">
                    @foreach (['SUS avancado', 'TISS homologado', 'TDMS', 'Laboratorio', 'ICP-Brasil', 'SAE completa', 'Compras completas', 'Financeiro avancado'] as $item)
                        <span class="rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800">{{ $item }}</span>
                    @endforeach
                </div>
            </x-ui.card>
        </section>

        <x-ui.card title="Planos sugeridos" padding="p-4">
            <div class="grid gap-3 lg:grid-cols-4">
                @foreach ($plans as $plan)
                    <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4">
                        <p class="text-sm font-bold text-slate-950">{{ $plan['name'] }}</p>
                        <p class="mt-1 text-xs font-semibold uppercase text-slate-500">{{ $plan['target'] }}</p>
                        <p class="mt-3 text-sm leading-6 text-slate-600">{{ $plan['features'] }}</p>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
