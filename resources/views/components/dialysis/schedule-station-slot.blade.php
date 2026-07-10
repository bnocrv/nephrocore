@props(['station', 'occurrence' => null])

<div class="min-h-36 rounded-[var(--nc-radius-md)] border p-3 {{ $occurrence ? 'border-blue-200 bg-blue-50/70' : 'border-slate-200 bg-white' }}">
    <div class="flex items-start justify-between gap-2">
        <strong class="text-sm text-slate-950">{{ $station->code }}</strong>
        @if ($occurrence)
            <x-dialysis.schedule-occurrence-status-badge :status="$occurrence->status" />
        @endif
    </div>

    @if ($occurrence)
        <p class="mt-3 text-sm font-bold text-slate-950">{{ $occurrence->patient?->display_name }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $occurrence->machine?->code ?? 'Máquina a definir' }}</p>

        <div class="mt-3 flex flex-wrap gap-2">
            @if ($occurrence->status === 'scheduled')
                <form method="post" action="{{ route('dialysis.schedule.occurrences.confirm', $occurrence) }}">
                    @csrf
                    <button type="submit" class="rounded-[var(--nc-radius-sm)] border border-blue-200 bg-white px-2.5 py-1.5 text-xs font-bold text-blue-800 hover:bg-blue-50">Confirmar</button>
                </form>
            @endif

            @if ($occurrence->status === 'confirmed')
                <form method="post" action="{{ route('dialysis.schedule.occurrences.generate-session', $occurrence) }}">
                    @csrf
                    <button type="submit" class="rounded-[var(--nc-radius-sm)] border border-blue-200 bg-white px-2.5 py-1.5 text-xs font-bold text-blue-800 hover:bg-blue-50">Gerar sessão</button>
                </form>
            @endif
        </div>
    @else
        <p class="mt-3 text-sm font-medium text-slate-400">Livre</p>
    @endif
</div>
