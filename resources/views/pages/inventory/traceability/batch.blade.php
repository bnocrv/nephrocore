<x-layouts.app :title="'Rastro lote '.$batch->batch_number" active="inventory">
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div><h1 class="text-xl font-bold">{{ $batch->item?->name }}</h1><p class="text-sm text-slate-600">Lote {{ $batch->batch_number }}</p></div>
            <div class="flex gap-2">
                <a class="rounded border px-3 py-2 text-sm" href="{{ route('inventory.batches.patients', $batch) }}">Pacientes</a>
                <a class="rounded border px-3 py-2 text-sm" href="{{ route('inventory.batches.sessions', $batch) }}">Sessões</a>
                <a class="rounded border px-3 py-2 text-sm" href="{{ route('inventory.batches.locations', $batch) }}">Locais</a>
            </div>
        </div>
        <x-inventory.batch-sanitary-status-badge :batch="$batch" />
        <x-inventory.batch-trace-timeline :events="$events" />
    </section>
</x-layouts.app>
