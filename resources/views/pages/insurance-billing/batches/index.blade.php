<x-layouts.app title="Lotes de convênios" active="insurance-billing">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Convênios" title="Lotes de faturamento" description="Valide, exporte, envie, cancele ou feche lotes de convênio." icon="archive">
            <x-ui.button :href="route('insurance-billing.batches.create')" icon="plus">Novo lote</x-ui.button>
            <x-ui.button :href="route('insurance-billing.guides.index')" variant="secondary" icon="file-text">Guias</x-ui.button>
        </x-ui.page-intro>

        <div class="grid gap-3">
            @forelse ($batches as $batch)
                <a href="{{ route('insurance-billing.batches.show', $batch) }}" class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 hover:border-cyan-200">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-950">{{ $batch->batch_number }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $batch->competence_month }}/{{ $batch->competence_year }} · {{ $batch->provider?->trade_name ?: $batch->provider?->legal_name }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-slate-950">R$ {{ number_format((float) $batch->total_amount, 2, ',', '.') }}</p>
                            <p class="text-xs font-semibold text-slate-500">{{ $batch->status?->label() ?? $batch->status }}</p>
                        </div>
                    </div>
                </a>
            @empty
                <x-ui.empty-state icon="archive" title="Sem lotes" description="Crie um lote para iniciar o fechamento de convênios." />
            @endforelse
        </div>

        {{ $batches->links() }}
    </div>
</x-layouts.app>
