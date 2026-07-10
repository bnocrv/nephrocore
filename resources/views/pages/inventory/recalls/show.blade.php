<x-layouts.app :title="$recall->title" active="inventory">
    <div class="nc-page-stack">
        <x-ui.card>
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Recall {{ $recall->recall_number }}</p>
                    <h1 class="mt-1 text-xl font-bold text-slate-950">{{ $recall->title }}</h1>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-700">{{ $recall->description }}</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-inventory.recall-severity-badge :severity="$recall->severity" />
                    <x-inventory.recall-status-badge :status="$recall->status" />
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Adicionar lote afetado">
            <form method="POST" action="{{ route('inventory.recalls.items.store', $recall) }}" class="grid gap-4 md:grid-cols-[1fr_auto]">
                @csrf
                <x-ui.input name="batch_id" label="ID do lote" placeholder="Informe o identificador do lote" required />
                <div class="flex items-end">
                    <x-ui.button icon="plus">Adicionar lote</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card title="Lotes afetados">
            <div class="space-y-3">
                @forelse($recall->recallItems as $item)
                    <div class="rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-950">{{ $item->batch?->item?->name }} · {{ $item->batch?->batch_number }}</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    Afetado {{ $item->affected_quantity }} · localizado {{ $item->located_quantity }} · consumido {{ $item->consumed_quantity }}
                                </p>
                            </div>
                            <span class="text-sm font-semibold text-slate-600">{{ $item->status?->label() }}</span>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('inventory.recall-items.quarantine', $item) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button variant="secondary" size="sm" icon="shield-alert">Quarentena</x-ui.button>
                            </form>
                            <form method="POST" action="{{ route('inventory.recall-items.release', $item) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button variant="secondary" size="sm" icon="unlock">Liberar</x-ui.button>
                            </form>
                            <form method="POST" action="{{ route('inventory.recall-items.dispose', $item) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button variant="danger" size="sm" icon="trash-2">Descartar</x-ui.button>
                            </form>
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state icon="package-x" title="Nenhum lote vinculado" description="Adicione os lotes afetados para iniciar rastreabilidade, bloqueio e descarte controlado." />
                @endforelse
            </div>
        </x-ui.card>

        <x-ui.card title="Encerramento">
            <form method="POST" action="{{ route('inventory.recalls.close', $recall) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <x-ui.textarea name="closure_notes" label="Notas de encerramento">{{ old('closure_notes') }}</x-ui.textarea>
                <div class="flex justify-end">
                    <x-ui.button icon="check-circle">Encerrar recall</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
