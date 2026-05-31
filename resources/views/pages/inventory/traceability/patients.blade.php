<x-layouts.app :title="'Pacientes lote '.$batch->batch_number" active="inventory">
    <section class="space-y-3">
        <h1 class="text-xl font-bold">Pacientes expostos · {{ $batch->batch_number }}</h1>
        @forelse($patients as $event)<x-inventory.patient-exposure-card :event="$event" />@empty<p class="text-sm text-slate-500">Nenhum paciente exposto.</p>@endforelse
    </section>
</x-layouts.app>
