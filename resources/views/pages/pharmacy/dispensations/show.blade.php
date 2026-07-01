<x-layouts.app title="Dispensação {{ $dispensation->dispensation_number }}" active="pharmacy">
    <div class="space-y-5">
        <x-ui.page-intro eyebrow="Dispensação" title="Dispensação {{ $dispensation->dispensation_number }}" description="{{ $dispensation->patient?->display_name ?? 'Paciente não informado' }}" icon="pill">
            <x-pharmacy.dispensation-status-badge :status="$dispensation->status" />
        </x-ui.page-intro>

        <x-ui.card>
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-950">Fluxo da dispensação</h2>
                    <p class="mt-1 text-sm text-slate-500">Atualize a etapa sem sair da tela de conferência.</p>
                </div>
                <div class="nc-action-row">
                    <form method="POST" action="{{ route('pharmacy.dispensations.separate', $dispensation) }}">
                        @csrf
                        @method('PATCH')
                        <x-ui.button size="sm" variant="secondary" icon="package-check">Separar</x-ui.button>
                    </form>
                    <form method="POST" action="{{ route('pharmacy.dispensations.dispense', $dispensation) }}">
                        @csrf
                        @method('PATCH')
                        <x-ui.button size="sm" icon="check">Dispensar</x-ui.button>
                    </form>
                    <form method="POST" action="{{ route('pharmacy.dispensations.deliver', $dispensation) }}">
                        @csrf
                        @method('PATCH')
                        <x-ui.button size="sm" variant="dark" icon="send">Entregar</x-ui.button>
                    </form>
                </div>
            </div>
        </x-ui.card>

        <div class="grid gap-3">
            @forelse($dispensation->items as $item)
                <x-pharmacy.dispensation-item-card :item="$item" />
            @empty
                <x-ui.card>
                    <x-ui.empty-state icon="package-open" title="Sem itens" description="Nenhum item foi associado a esta dispensação." />
                </x-ui.card>
            @endforelse
        </div>
    </div>
</x-layouts.app>
