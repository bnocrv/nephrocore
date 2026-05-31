<x-layouts.app title="Adequação dialítica" active="dialysis">
    <div class="space-y-6" data-dialysis-indicators>
        <header class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-semibold uppercase text-slate-500">{{ $patient->registration_number }}</p><h1 class="text-2xl font-semibold text-slate-950">{{ $patient->display_name }}</h1><p class="text-sm text-slate-500">Painel de adequação dialítica</p></div><x-dialysis.risk-level-badge :risk="$latestTrend->risk_level"/></header>
        <div class="grid gap-4 lg:grid-cols-4">
            <x-ui.card><x-dialysis.adequacy-score-ring :score="$latestTrend->adequacy_score_avg"/></x-ui.card>
            <x-dialysis.indicator-card label="Kt/V médio" :value="$latestTrend->ktv_avg"/>
            <x-dialysis.indicator-card label="URR médio" :value="$latestTrend->urr_avg ? $latestTrend->urr_avg.'%' : null"/>
            <x-ui.card title="Tendência"><x-dialysis.trend-direction-icon :trend="$latestTrend->adequacy_trend"/></x-ui.card>
        </div>
        <x-ui.card title="Histórico de sessões">
            <div class="mb-4" data-ktv-chart data-points='@json($indicators->reverse()->values()->map(fn($i) => ["label" => $i->calculated_at?->format("d/m"), "ktv" => $i->ktv_daugirdas, "score" => $i->adequacy_score]))'></div>
            <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="text-left text-slate-500"><th class="py-2">Sessão</th><th>Kt/V</th><th>URR</th><th>UF</th><th>Status</th><th></th></tr></thead><tbody>@foreach($indicators as $indicator)<tr class="border-t border-slate-100"><td class="py-3">{{ $indicator->session?->session_number }}</td><td>{{ $indicator->ktv_daugirdas ?? '—' }}</td><td>{{ $indicator->urr_percent ? $indicator->urr_percent.'%' : '—' }}</td><td>{{ $indicator->uf_achievement_percent ? $indicator->uf_achievement_percent.'%' : '—' }}</td><td><x-dialysis.adequacy-status-badge :status="$indicator->overall_adequacy_status"/></td><td><x-ui.button size="sm" variant="secondary" :href="route('dialysis.sessions.indicators.show', $indicator->session_id)">Ver sessão</x-ui.button></td></tr>@endforeach</tbody></table></div>
        </x-ui.card>
    </div>
</x-layouts.app>
