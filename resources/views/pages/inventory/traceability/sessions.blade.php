<x-layouts.app :title="'Sessões lote '.$batch->batch_number" active="inventory">
    <section class="space-y-3">
        <h1 class="text-xl font-bold">Sessões impactadas · {{ $batch->batch_number }}</h1>
        @forelse($sessions as $event)
            <div class="border border-slate-200 bg-white p-3"><p class="font-semibold">{{ $event->hemodialysisSession?->session_number }}</p><p class="text-sm text-slate-600">{{ $event->patient?->full_name }} · {{ optional($event->occurred_at)->format('d/m/Y H:i') }}</p></div>
        @empty<p class="text-sm text-slate-500">Nenhuma sessão impactada.</p>@endforelse
    </section>
</x-layouts.app>
