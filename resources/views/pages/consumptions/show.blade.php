<x-layouts.app title="Consumo rastreado" active="consumptions">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Consumo rastreado" :title="$consumption->patient?->display_name ?? $consumption->patient?->full_name" description="{{ $consumption->consumption_context?->label() }} / {{ $consumption->occurred_at?->format('d/m/Y H:i') }}" icon="clipboard-check">
            <x-consumptions.consumption-status-badge :status="$consumption->status" />
        </x-ui.page-intro>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
            <section class="space-y-4">
                <x-ui.card>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-slate-950">Baixa e controle</h2>
                            <p class="mt-1 text-sm text-slate-500">Ações operacionais do consumo selecionado.</p>
                        </div>
                        <div class="nc-action-row">
                            <form method="POST" action="{{ route('consumptions.confirm', $consumption) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button size="sm" icon="check">Confirmar baixa</x-ui.button>
                            </form>
                            <form method="POST" action="{{ route('consumptions.cancel', $consumption) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button size="sm" variant="danger" icon="x">Cancelar</x-ui.button>
                            </form>
                        </div>
                    </div>
                </x-ui.card>

                <div class="grid gap-3">
                    @forelse($consumption->items as $item)
                        <x-consumptions.consumption-item-card :item="$item" />
                    @empty
                        <x-ui.card>
                            <x-ui.empty-state icon="package-open" title="Sem itens" description="Nenhum item foi associado a este consumo." />
                        </x-ui.card>
                    @endforelse
                </div>
            </section>

            @if(auth()->user()?->hasPermission('inventory_controlled_items.manage') || auth()->user()?->hasPermission('patient_consumptions.dashboard'))
                <aside class="xl:sticky xl:top-24 xl:self-start">
                    <x-consumptions.cost-summary-card :summary="app(\App\Modules\Consumptions\Services\PatientConsumptionCostService::class)->summary($consumption)" />
                </aside>
            @endif
        </div>
    </div>
</x-layouts.app>
