<x-layouts.app title="Dashboard Executivo" active="dashboard" :breadcrumbs="[['label' => 'Dashboard']]">
    <div class="space-y-6">
        <x-dashboard.profile-summary :summary="$profileSummary" :security="$securitySnapshot" />

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($executiveMetrics as $metric)
                <x-dashboard.executive-metric-card :metric="$metric" />
            @endforeach
        </section>
        @if ($complementaryMetrics->isNotEmpty())
            <details class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4 shadow-sm">
                <summary class="cursor-pointer text-sm font-semibold text-slate-700">
                    Ver indicadores complementares ({{ $complementaryMetrics->count() }})
                </summary>
                <section class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($complementaryMetrics as $metric)
                        <x-dashboard.executive-metric-card :metric="$metric" />
                    @endforeach
                </section>
            </details>
        @endif
        @if (auth()->user()?->hasPermission('analytics.view'))
            <div class="flex justify-end">
                <x-ui.button :href="route('analytics.index')" variant="secondary" icon="bar-chart-3">Explorar todos os indicadores</x-ui.button>
            </div>
        @endif

        <section class="grid gap-6 xl:grid-cols-[1.3fr_0.7fr]">
            <x-ui.card title="Visão Operacional" subtitle="Status técnico real sempre que disponível, com leitura executiva para operação.">
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($operationalStatus as $status)
                        <x-dashboard.operational-status-card :status="$status" />
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Atalhos Rápidos" subtitle="Ações liberadas por RBAC e fluxos futuros sinalizados com clareza.">
                <div class="space-y-3">
                    @forelse ($quickActions as $action)
                        <x-dashboard.quick-action-card :action="$action" />
                    @empty
                        <x-ui.empty-state icon="shield-check" title="Sem atalhos liberados" description="Seu perfil ainda não possui ações rápidas disponíveis." />
                    @endforelse
                </div>
            </x-ui.card>
        </section>

        <section class="grid gap-6 xl:grid-cols-[0.95fr_1.05fr]">
            <x-ui.card title="Snapshot Clínico" subtitle="Indicadores preparados para integração com o módulo clínico, sem criar funcionalidade assistencial incompleta.">
                @if ($clinicalSnapshot->isNotEmpty())
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($clinicalSnapshot as $item)
                            <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-slate-50/70 p-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 items-center justify-center rounded-[var(--nc-radius-sm)] bg-white text-teal-700 ring-1 ring-teal-100">
                                        <x-ui.icon :name="$item['icon']" size="17" />
                                    </span>
                                    <div>
                                        <p class="text-2xl font-bold text-slate-950">{{ $item['value'] }}</p>
                                        <p class="text-sm font-semibold text-slate-700">{{ $item['label'] }}</p>
                                    </div>
                                </div>
                                <p class="mt-3 text-sm leading-6 text-slate-500">{{ $item['detail'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <x-ui.empty-state icon="stethoscope" title="Snapshot clínico restrito" description="Indicadores clínicos aparecem para perfis com permissão assistencial." />
                @endif
            </x-ui.card>

            <x-ui.card title="Alertas Inteligentes" subtitle="Sinais estratégicos por categoria e permissão, preparados para dados reais.">
                <div class="space-y-3">
                    @forelse ($alerts as $alert)
                        <x-dashboard.alert-item :alert="$alert" />
                    @empty
                        <x-ui.empty-state icon="bell" title="Sem alertas para seu perfil" description="Nenhum alerta estratégico está disponível agora." />
                    @endforelse
                </div>
            </x-ui.card>
        </section>

        <section class="space-y-4">
            <x-ui.section-header title="Mapa de Módulos" subtitle="Arquitetura funcional visível conforme RBAC, com progresso de implantação e ação principal." />
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($moduleCards as $module)
                    <x-dashboard.module-progress-card :module="$module" />
                @empty
                    <x-ui.empty-state icon="layout-grid" title="Nenhum módulo habilitado" description="Solicite revisão de permissões para liberar o mapa funcional." />
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.app>
