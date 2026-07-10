<x-layouts.app title="Indicadores" active="analytics" :breadcrumbs="[['label' => 'Indicadores']]">
    <div class="space-y-6">
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat-card label="Pacientes ativos" :value="$patientCount" icon="users" tone="blue" />
            <x-ui.stat-card label="Sessões HD hoje" :value="$sessionsToday" icon="calendar-check" tone="emerald" />
            <x-ui.stat-card label="HD em andamento" :value="$sessionsInProgress" icon="activity" tone="amber" />
            <x-ui.stat-card label="Ocupação operacional" value="{{ number_format($occupancyRate, 1, ',', '.') }}%" icon="gauge" tone="slate" />
        </section>

        <section class="grid gap-6 xl:grid-cols-[1fr_.85fr]">
            <x-ui.card title="Visão assistencial e operacional" subtitle="Indicadores consolidados da unidade selecionada.">
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-dashboard.metric-widget title="Sessões concluídas hoje" :value="$completedSessionsToday" icon="check-circle" description="Produção diária da hemodiálise" />
                    <x-dashboard.metric-widget title="Itens ativos no estoque" :value="$activeInventoryItems" icon="package" description="Catálogo operacional da unidade" />
                    <x-dashboard.metric-widget title="Conflitos de agenda" :value="$scheduling['open_conflicts']" icon="calendar-x" description="Pendências detectadas pelo motor" />
                    <x-dashboard.metric-widget title="Sugestões de agenda" :value="$scheduling['pending_suggestions']" icon="sparkles" description="Alternativas aguardando revisão" />
                </div>
            </x-ui.card>

            <x-ui.card title="Resumo financeiro mensal" subtitle="Valores realizados na competência atual.">
                <div class="space-y-4">
                    <div class="rounded-[var(--nc-radius-sm)] bg-emerald-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Receitas</p>
                        <p class="mt-2 text-2xl font-bold text-emerald-950">R$ {{ number_format($monthlyRevenue, 2, ',', '.') }}</p>
                    </div>
                    <div class="rounded-[var(--nc-radius-sm)] bg-amber-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Despesas</p>
                        <p class="mt-2 text-2xl font-bold text-amber-950">R$ {{ number_format($monthlyExpenses, 2, ',', '.') }}</p>
                    </div>
                    <p class="text-xs text-slate-500">Atualizado em {{ $generatedAt->format('d/m/Y H:i') }}.</p>
                </div>
            </x-ui.card>
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <x-ui.card title="Sessões HD por status" subtitle="Distribuição operacional do dia.">
                <div class="space-y-4">
                    @foreach ($sessionStatusChart as $item)
                        <div>
                            <div class="mb-1 flex justify-between text-xs font-semibold text-slate-600"><span>{{ $item['label'] }}</span><span>{{ $item['value'] }}</span></div>
                            <div class="h-3 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-cyan-500" style="width: {{ $item['percentage'] }}%"></div></div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Fluxo financeiro semestral" subtitle="Receitas e despesas realizadas por mês.">
                <div class="flex h-52 items-end gap-4">
                    @foreach ($cashFlowChart as $item)
                        <div class="flex min-w-0 flex-1 flex-col items-center gap-2">
                            <div class="flex h-40 items-end gap-1">
                                <div class="w-3 rounded-t bg-emerald-500" style="height: {{ max(4, $item['revenue_percentage']) }}%" title="Receitas: R$ {{ number_format($item['revenue'], 2, ',', '.') }}"></div>
                                <div class="w-3 rounded-t bg-amber-400" style="height: {{ max(4, $item['expenses_percentage']) }}%" title="Despesas: R$ {{ number_format($item['expenses'], 2, ',', '.') }}"></div>
                            </div>
                            <span class="text-xs font-semibold uppercase text-slate-500">{{ $item['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 flex gap-4 text-xs font-semibold text-slate-600"><span class="text-emerald-700">■ Receitas</span><span class="text-amber-600">■ Despesas</span></div>
            </x-ui.card>
        </section>

        <x-ui.card title="Governança da informação" subtitle="Eventos auditáveis registrados nas últimas 24 horas.">
            <div class="flex items-center gap-4"><span class="text-4xl font-bold text-slate-950">{{ $auditEvents24h }}</span><span class="text-sm text-slate-500">ações rastreadas entre acessos, alterações e rotinas operacionais.</span></div>
        </x-ui.card>
    </div>
</x-layouts.app>
