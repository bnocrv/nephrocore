<x-layouts.app title="Indicadores dialíticos" active="dialysis">
    <div class="space-y-6" data-dialysis-indicators data-indicator-status="{{ $indicator?->overall_adequacy_status }}">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase text-slate-500">{{ $session->session_number }}</p>
                <h1 class="text-2xl font-semibold text-slate-950">Indicadores dialíticos</h1>
                <p class="text-sm text-slate-500">{{ $session->patient?->display_name }} · {{ $session->session_date?->format('d/m/Y') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-dialysis.lab-data-status :indicator="$indicator"/>
                @if($indicator)<x-dialysis.adequacy-status-badge :status="$indicator->overall_adequacy_status"/>@endif
            </div>
        </header>

        <div class="grid gap-4 xl:grid-cols-4">
            <x-dialysis.indicator-card label="Kt/V Daugirdas II" :value="$indicator?->ktv_daugirdas" :meta="$indicator?->ktv_target ?? 1.2" :status="$indicator?->ktv_daugirdas_status"/>
            <x-dialysis.indicator-card label="URR" :value="$indicator?->urr_percent ? $indicator->urr_percent.'%' : null" meta="65%" :status="$indicator?->urr_status"/>
            <x-dialysis.indicator-card label="UF realizada" :value="$indicator?->uf_achieved_ml ? number_format((float) $indicator->uf_achieved_ml, 0, ',', '.').' ml' : null" :meta="$indicator?->uf_prescribed_ml ? number_format((float) $indicator->uf_prescribed_ml, 0, ',', '.').' ml' : null" :status="$indicator?->uf_status"/>
            <x-ui.card><x-dialysis.adequacy-score-ring :score="$indicator?->adequacy_score"/></x-ui.card>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <x-ui.card title="UF Rate"><x-dialysis.uf-rate-safety-indicator :rate="$indicator?->uf_rate_ml_h" :post-weight="$indicator?->post_weight_kg"/><p class="mt-3 text-sm text-slate-600">Limite de referência: 13 ml/h/kg.</p></x-ui.card>
            <x-ui.card title="Tempo efetivo"><p class="text-2xl font-semibold text-slate-950">{{ $indicator?->effective_duration_minutes ?? '—' }} min</p><p class="mt-1 text-sm text-slate-500">{{ $indicator?->time_efficiency_percent ? $indicator->time_efficiency_percent.'%' : 'Eficiência pendente' }}</p></x-ui.card>
            <x-ui.card title="Fluxo sanguíneo"><p class="text-2xl font-semibold text-slate-950">{{ $indicator?->blood_flow_achieved_avg_ml_min ?? '—' }}</p><p class="mt-1 text-sm text-slate-500">Prescrito {{ $indicator?->blood_flow_prescribed_ml_min ?? '—' }} ml/min</p></x-ui.card>
        </div>

        <div class="grid gap-4 lg:grid-cols-[1fr_360px]">
            <x-ui.card title="Warnings KDOQI/KDIGO">
                <div class="space-y-2">
                    @forelse(($indicator?->warnings ?? []) as $warning)
                        <div class="rounded-lg bg-amber-50 px-3 py-2 text-sm font-medium text-amber-800">{{ $warning }}</div>
                    @empty
                        <p class="text-sm text-slate-500">Sem warnings calculados.</p>
                    @endforelse
                </div>
            </x-ui.card>
            <x-ui.card title="Dados do cálculo">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">BUN pré</dt><dd>{{ $indicator?->pre_bun_mg_dl ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">BUN pós</dt><dd>{{ $indicator?->post_bun_mg_dl ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Peso pré</dt><dd>{{ $indicator?->pre_weight_kg ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Peso pós</dt><dd>{{ $indicator?->post_weight_kg ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Completude</dt><dd>{{ $indicator?->data_completeness_percent ? $indicator->data_completeness_percent.'%' : '—' }}</dd></div>
                </dl>
            </x-ui.card>
        </div>

        <x-dialysis.formula-disclosure :formulas="$indicator?->formula_used ?? []"/>

        <div class="flex flex-wrap gap-2">
            @can('view', $session)<x-ui.button variant="secondary" :href="route('dialysis.sessions.show', $session)" icon="external-link">Abrir sessão</x-ui.button>@endcan
            @if(auth()->user()->hasPermission('dialysis_indicators.input_lab_data'))<x-ui.button variant="secondary" :href="route('dialysis.sessions.lab-data.edit', $session)" icon="flask-conical">Dados laboratoriais</x-ui.button>@endif
            @if(auth()->user()->hasPermission('dialysis_indicators.recalculate'))<form method="POST" action="{{ route('dialysis.sessions.indicators.calculate', $session) }}">@csrf<x-ui.button icon="refresh-cw">Recalcular</x-ui.button></form>@endif
        </div>
    </div>
</x-layouts.app>
