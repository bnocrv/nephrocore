<x-layouts.app title="Tendências dialíticas" active="dialysis">
    <div class="space-y-6">
        <header><p class="text-xs font-semibold uppercase text-slate-500">{{ $patient->registration_number }}</p><h1 class="text-2xl font-semibold text-slate-950">Tendências de adequação</h1><p class="text-sm text-slate-500">{{ $patient->display_name }}</p></header>
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach($trends as $trend)
                <x-ui.card :title="$trend->period_label">
                    <div class="flex items-center justify-between gap-3"><x-dialysis.trend-direction-icon :trend="$trend->adequacy_trend"/><x-dialysis.risk-level-badge :risk="$trend->risk_level"/></div>
                    <dl class="mt-4 grid grid-cols-3 gap-3 text-sm"><div><dt class="text-slate-500">Kt/V</dt><dd class="font-semibold">{{ $trend->ktv_avg ?? '—' }}</dd></div><div><dt class="text-slate-500">URR</dt><dd class="font-semibold">{{ $trend->urr_avg ? $trend->urr_avg.'%' : '—' }}</dd></div><div><dt class="text-slate-500">Score</dt><dd class="font-semibold">{{ $trend->adequacy_score_avg ?? '—' }}</dd></div></dl>
                    @if($trend->clinical_alert)<p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm font-medium text-red-800">{{ $trend->clinical_alert_reason }}</p>@endif
                </x-ui.card>
            @endforeach
        </div>
    </div>
</x-layouts.app>
