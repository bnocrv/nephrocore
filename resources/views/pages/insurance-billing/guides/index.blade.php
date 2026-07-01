<x-layouts.app title="Guias TISS" active="insurance-billing">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Convênios" title="Guias TISS" description="Cadastre, valide e acompanhe guias por paciente, operadora, status e valor." icon="file-text">
            <x-ui.button :href="route('insurance-billing.guides.create')" icon="plus">Nova guia</x-ui.button>
            <x-ui.button :href="route('insurance-billing.batches.index')" variant="secondary" icon="archive">Lotes</x-ui.button>
        </x-ui.page-intro>

        <div class="grid gap-3">
            @forelse ($guides as $guide)
                <a href="{{ route('insurance-billing.guides.show', $guide) }}" class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 hover:border-cyan-200">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-950">{{ $guide->guide_number }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $guide->patient->display_name }} · {{ $guide->provider?->trade_name ?: $guide->provider?->legal_name }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-slate-950">R$ {{ number_format((float) $guide->total_amount, 2, ',', '.') }}</p>
                            <p class="text-xs font-semibold text-slate-500">{{ $guide->status->label() }}</p>
                        </div>
                    </div>
                </a>
            @empty
                <x-ui.empty-state icon="file-text" title="Sem guias" description="Cadastre uma guia para faturar atendimento ou sessão." />
            @endforelse
        </div>

        {{ $guides->links() }}
    </div>
</x-layouts.app>
