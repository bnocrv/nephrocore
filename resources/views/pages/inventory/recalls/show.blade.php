<x-layouts.app :title="$recall->title" active="inventory">
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div><h1 class="text-xl font-bold">{{ $recall->title }}</h1><p class="text-sm text-slate-600">{{ $recall->recall_number }}</p></div>
            <div class="flex gap-2"><x-inventory.recall-severity-badge :severity="$recall->severity" /><x-inventory.recall-status-badge :status="$recall->status" /></div>
        </div>
        <p class="text-sm text-slate-700">{{ $recall->description }}</p>
        <form method="POST" action="{{ route('inventory.recalls.items.store', $recall) }}" class="flex flex-wrap gap-2">@csrf<input class="rounded border-slate-300" name="batch_id" placeholder="ID do lote"><button class="rounded bg-slate-900 px-3 py-2 text-sm font-semibold text-white">Adicionar lote</button></form>
        <div class="space-y-3">
            @foreach($recall->recallItems as $item)
                <div class="border border-slate-200 bg-white p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2"><p class="font-semibold">{{ $item->batch?->item?->name }} · {{ $item->batch?->batch_number }}</p><span class="text-sm text-slate-600">{{ $item->status?->label() }}</span></div>
                    <p class="text-sm text-slate-600">Afetado {{ $item->affected_quantity }} · localizado {{ $item->located_quantity }} · consumido {{ $item->consumed_quantity }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('inventory.recall-items.quarantine', $item) }}">@csrf @method('PATCH')<button class="rounded border px-3 py-1 text-sm">Quarentena</button></form>
                        <form method="POST" action="{{ route('inventory.recall-items.release', $item) }}">@csrf @method('PATCH')<button class="rounded border px-3 py-1 text-sm">Liberar</button></form>
                        <form method="POST" action="{{ route('inventory.recall-items.dispose', $item) }}">@csrf @method('PATCH')<button class="rounded border border-red-200 px-3 py-1 text-sm text-red-700">Descartar</button></form>
                    </div>
                </div>
            @endforeach
        </div>
        <form method="POST" action="{{ route('inventory.recalls.close', $recall) }}">@csrf @method('PATCH')<textarea class="w-full rounded border-slate-300" name="closure_notes" rows="2" placeholder="Notas de encerramento"></textarea><button class="mt-2 rounded bg-slate-900 px-3 py-2 text-sm font-semibold text-white">Encerrar recall</button></form>
    </section>
</x-layouts.app>
