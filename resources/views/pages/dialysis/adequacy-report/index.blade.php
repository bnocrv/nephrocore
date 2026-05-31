<x-layouts.app title="Relatório de adequação HD" active="dialysis">
    <div class="space-y-6" data-dialysis-indicators>
        <header class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-semibold uppercase text-slate-500">Unidade ativa</p><h1 class="text-2xl font-semibold text-slate-950">Relatório de adequação dialítica</h1><p class="text-sm text-slate-500">Kt/V, URR, UF rate e tendência da unidade.</p></div><form method="POST" action="{{ route('dialysis.adequacy-report.export') }}">@csrf<x-ui.button icon="download">Exportar</x-ui.button></form></header>
        <div class="grid gap-4 lg:grid-cols-4">
            <x-dialysis.indicator-card label="% sessões adequadas" :value="$report['kpis']['adequacy_rate'].'%'"/>
            <x-dialysis.indicator-card label="Sessões calculadas" :value="$report['kpis']['sessions_total']"/>
            <x-dialysis.indicator-card label="Pacientes inadequados" :value="$report['kpis']['patients_inadequate']"/>
            <x-dialysis.indicator-card label="Alto/crítico risco" :value="$report['kpis']['patients_high_risk']"/>
        </div>
        <div class="grid gap-4 lg:grid-cols-[360px_1fr]">
            <x-ui.card title="Distribuição Kt/V"><div data-ktv-distribution data-points='@json($report["distribution"])' class="space-y-2">@foreach($report['distribution'] as $range => $count)<div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm"><span>{{ $range }}</span><strong>{{ $count }}</strong></div>@endforeach</div></x-ui.card>
            <x-ui.card title="Pacientes com inadequação"><div class="overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="text-left text-slate-500"><th class="py-2">Paciente</th><th>Kt/V</th><th>URR</th><th>Score</th><th>Status</th></tr></thead><tbody>@forelse($report['patients'] as $row)<tr class="border-t border-slate-100"><td class="py-3">{{ $row['patient'] }}</td><td>{{ $row['ktv'] ?? '—' }}</td><td>{{ $row['urr'] ?? '—' }}</td><td>{{ $row['score'] ?? '—' }}</td><td>{{ $row['status'] }}</td></tr>@empty<tr><td colspan="5" class="py-6 text-center text-slate-500">Sem inadequações no período.</td></tr>@endforelse</tbody></table></div></x-ui.card>
        </div>
    </div>
</x-layouts.app>
