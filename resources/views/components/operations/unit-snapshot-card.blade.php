@props(['snapshot'])

<div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4" data-unit-snapshot>
    <div class="flex items-start justify-between gap-4">
        <div>
            <p class="text-sm font-semibold text-slate-500">Unidade</p>
            <p class="mt-1 text-lg font-bold text-slate-950">{{ $snapshot['unit_name'] ?? 'Unidade operacional' }}</p>
        </div>
        <p class="text-2xl font-bold text-slate-950">{{ $snapshot['stations']['occupancy_percent'] ?? 0 }}%</p>
    </div>
    <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
        <div><span class="text-slate-500">Salas</span><strong class="ml-2 text-slate-950">{{ $snapshot['rooms']['operational'] ?? 0 }}/{{ $snapshot['rooms']['total'] ?? 0 }}</strong></div>
        <div><span class="text-slate-500">Posições</span><strong class="ml-2 text-slate-950">{{ $snapshot['stations']['occupied'] ?? 0 }}/{{ $snapshot['stations']['total'] ?? 0 }}</strong></div>
        <div><span class="text-slate-500">Máquinas</span><strong class="ml-2 text-slate-950">{{ $snapshot['machines']['in_use'] ?? 0 }}/{{ $snapshot['machines']['total'] ?? 0 }}</strong></div>
        <div><span class="text-slate-500">TDMS</span><strong class="ml-2 text-slate-950">{{ $snapshot['tdms']['supported'] ?? 0 }}</strong></div>
    </div>
</div>
