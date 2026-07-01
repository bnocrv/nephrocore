<x-layouts.app title="Glosas de convênios" active="insurance-billing">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="alert-triangle"
            title="Glosas de convênios"
            description="Acompanhe glosas abertas, valores impactados e recursos pendentes."
        />

        <div class="grid gap-3">
            @forelse ($glosses as $gloss)
                <a href="{{ route('insurance-billing.glosses.show', $gloss) }}" class="flex flex-col gap-3 rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <span>
                        <span class="block font-semibold text-slate-950">{{ $gloss->reason }}</span>
                        <span class="mt-1 block text-xs text-slate-500">Valor glosado</span>
                    </span>
                    <span class="text-base font-bold text-red-700">
                        R$ {{ number_format((float) $gloss->glossed_amount, 2, ',', '.') }}
                    </span>
                </a>
            @empty
                <x-ui.empty-state title="Sem glosas de convênio" description="Glosas importadas ou registradas aparecerão nesta fila." icon="check-circle" />
            @endforelse
        </div>
    </div>
</x-layouts.app>
