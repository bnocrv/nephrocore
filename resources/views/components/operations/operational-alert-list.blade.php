@props(['alerts' => []])

<div class="space-y-2" data-alert-list>
    @forelse($alerts as $alert)
        <div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white px-3 py-2">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-slate-950">{{ $alert['title'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $alert['description'] }}</p>
                </div>
                <span class="text-xs font-semibold uppercase text-slate-500">{{ $alert['severity'] }}</span>
            </div>
        </div>
    @empty
        <p class="rounded-[var(--nc-radius-sm)] border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">Nenhum alerta ativo.</p>
    @endforelse
</div>
