<x-layouts.app title="Consumos por paciente" active="consumptions">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Estoque assistencial" title="Consumos por paciente" description="Controle materiais, medicamentos, devoluções, perdas e rastreabilidade por paciente ou sessão." icon="clipboard-check">
            <x-ui.button :href="route('consumptions.create')" icon="plus">Novo consumo</x-ui.button>
            <x-ui.button :href="route('consumptions.dashboard')" variant="secondary" icon="layout-dashboard">Dashboard</x-ui.button>
            <x-ui.button :href="route('consumptions.protocols.index')" variant="secondary" icon="clipboard-list">Protocolos</x-ui.button>
        </x-ui.page-intro>

        <x-ui.card padding="p-0">
            <div class="divide-y divide-slate-100">
                @forelse($consumptions as $consumption)
                    <a href="{{ route('consumptions.show', $consumption) }}" class="group block p-4 nc-transition hover:bg-blue-50/40 sm:p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-950 group-hover:text-[var(--nc-primary)]">
                                    {{ $consumption->patient?->display_name ?? $consumption->patient?->full_name }}
                                </p>
                                <p class="mt-1 text-sm leading-6 text-slate-600">
                                    {{ $consumption->consumption_context?->label() }}
                                    <span class="text-slate-300">/</span>
                                    {{ $consumption->occurred_at?->format('d/m/Y H:i') }}
                                    <span class="text-slate-300">/</span>
                                    {{ $consumption->items_count ?? $consumption->items->count() }} itens
                                </p>
                            </div>
                            <x-consumptions.consumption-status-badge :status="$consumption->status" />
                        </div>
                    </a>
                @empty
                    <x-ui.empty-state icon="clipboard-check" title="Nenhum consumo registrado" description="Os consumos por paciente aparecerão aqui assim que forem lançados." />
                @endforelse
            </div>
        </x-ui.card>

        {{ $consumptions->links() }}
    </div>
</x-layouts.app>
