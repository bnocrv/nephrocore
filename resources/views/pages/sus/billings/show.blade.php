<x-layouts.app title="Faturamento SUS #{{ $billing->id }}" active="sus">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="receipt"
            title="Faturamento SUS #{{ $billing->id }}"
            description="Valide e exporte a produção preparada para esta remessa."
        >
            <x-sus.billing-status-badge :status="$billing->status" />
            <form method="post" action="{{ route('sus.billings.validate', $billing) }}">
                @csrf
                @method('patch')
                <x-ui.button type="submit" variant="secondary" size="sm" icon="check">Validar</x-ui.button>
            </form>
            <form method="post" action="{{ route('sus.billings.export', $billing) }}">
                @csrf
                @method('patch')
                <x-ui.button type="submit" size="sm" icon="download">Exportar</x-ui.button>
            </form>
        </x-ui.page-intro>

        <div class="grid gap-4 md:grid-cols-2">
            <x-sus.production-summary-card title="Itens" :value="$billing->total_items" />
            <x-sus.production-summary-card title="Receita estimada" value="R$ {{ number_format((float) $billing->total_amount, 2, ',', '.') }}" />
        </div>
    </div>
</x-layouts.app>
