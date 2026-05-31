@props(['alerts'])

<aside class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm" data-alert-panel>
    <div class="flex items-center justify-between gap-3">
        <h2 class="font-bold text-slate-950">Alertas ativos</h2>
        <x-ui.icon name="bell" size="18" class="text-amber-600" />
    </div>
    <div class="mt-4 space-y-3" data-alert-list>
        @forelse($alerts as $alert)
            <div class="rounded-md border border-slate-200 bg-slate-50 p-3">
                <p class="text-xs font-bold uppercase text-slate-500">{{ $alert['level_label'] }} · {{ $alert['station'] ?? 'Estação' }}</p>
                <p class="mt-1 font-semibold text-slate-900">{{ $alert['title'] }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $alert['patient'] }} · aberto há {{ $alert['duration_open'] ?? 0 }} min</p>
            </div>
        @empty
            <p class="text-sm text-slate-500">Sem alertas ativos no filtro atual.</p>
        @endforelse
    </div>
</aside>
