<x-layouts.app :title="'Locais lote '.$batch->batch_number" active="inventory">
    <section class="space-y-3">
        <h1 class="text-xl font-bold">Locais do lote · {{ $batch->batch_number }}</h1>
        @forelse($locations as $event)<x-inventory.batch-location-card :event="$event" />@empty<p class="text-sm text-slate-500">Nenhum local rastreado.</p>@endforelse
    </section>
</x-layouts.app>
