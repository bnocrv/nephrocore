<x-layouts.app title="Recalls de estoque" active="inventory">
    <section class="space-y-4">
        <div class="flex items-center justify-between gap-3"><h1 class="text-xl font-bold">Recalls de estoque</h1><a class="rounded bg-slate-900 px-3 py-2 text-sm font-semibold text-white" href="{{ route('inventory.recalls.create') }}">Novo recall</a></div>
        <div class="space-y-3">
            @forelse($recalls as $recall)
                <a class="block border border-slate-200 bg-white p-3" href="{{ route('inventory.recalls.show', $recall) }}">
                    <div class="flex flex-wrap items-center gap-2"><span class="font-semibold">{{ $recall->title }}</span><x-inventory.recall-severity-badge :severity="$recall->severity" /><x-inventory.recall-status-badge :status="$recall->status" /></div>
                    <p class="text-sm text-slate-600">{{ $recall->recall_number }} · {{ $recall->recall_items_count }} lote(s)</p>
                </a>
            @empty<p class="text-sm text-slate-500">Nenhum recall registrado.</p>@endforelse
        </div>
        {{ $recalls->links() }}
    </section>
</x-layouts.app>
