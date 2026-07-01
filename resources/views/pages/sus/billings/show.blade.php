<x-layouts.app title="Faturamento SUS #{{ $billing->id }}" active="sus">
    <div class="mb-4 flex flex-wrap gap-2">
        <x-sus.billing-status-badge :status="$billing->status" />
        <form method="post" action="{{ route('sus.billings.validate', $billing) }}">
            @csrf
            @method('patch')
            <button class="rounded border border-slate-300 px-3 py-1 text-sm font-semibold">Validar</button>
        </form>
        <form method="post" action="{{ route('sus.billings.export', $billing) }}">
            @csrf
            @method('patch')
            <button class="rounded bg-slate-950 px-3 py-1 text-sm font-semibold text-white">Exportar</button>
        </form>
    </div>
    <div class="grid gap-3 md:grid-cols-2">
        <x-sus.production-summary-card title="Itens" :value="$billing->total_items" />
        <x-sus.production-summary-card title="Receita estimada" value="R$ {{ number_format((float) $billing->total_amount, 2, ',', '.') }}" />
    </div>
</x-layouts.app>
