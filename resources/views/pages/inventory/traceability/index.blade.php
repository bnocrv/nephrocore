<x-layouts.app title="Rastreabilidade de lotes" active="inventory">
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-bold text-slate-900">Rastreabilidade de lotes</h1>
            <div class="flex gap-2">
                <a class="rounded bg-slate-900 px-3 py-2 text-sm font-semibold text-white" href="{{ route('inventory.recalls.index') }}">Recalls</a>
                <a class="rounded border border-slate-200 px-3 py-2 text-sm font-semibold" href="{{ route('inventory.traceability.reports') }}">Relatórios</a>
            </div>
        </div>
        <div class="grid gap-4 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <h2 class="mb-2 font-semibold">Eventos recentes</h2>
                <x-inventory.batch-trace-timeline :events="$events" />
            </div>
            <div class="space-y-3">
                <h2 class="font-semibold">Recalls abertos</h2>
                @forelse($recalls as $recall)
                    <a class="block border border-slate-200 bg-white p-3" href="{{ route('inventory.recalls.show', $recall) }}">
                        <span class="font-semibold">{{ $recall->title }}</span>
                        <span class="ml-2"><x-inventory.recall-severity-badge :severity="$recall->severity" /></span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Nenhum recall aberto.</p>
                @endforelse
            </div>
        </div>
        <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
            @foreach($batches as $batch)
                <a class="border border-slate-200 bg-white p-3" href="{{ route('inventory.batches.trace', $batch) }}">
                    <p class="font-semibold">{{ $batch->item?->name }}</p>
                    <p class="text-sm text-slate-600">Lote {{ $batch->batch_number }}</p>
                    <x-inventory.batch-sanitary-status-badge :batch="$batch" />
                </a>
            @endforeach
        </div>
    </section>
</x-layouts.app>
