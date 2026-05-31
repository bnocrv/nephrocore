<x-layouts.app title="Agenda Médica" active="clinical">
    <div class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-semibold uppercase text-slate-500">Agenda clínica</p><h1 class="text-2xl font-semibold">Consultas e retornos</h1></div><div class="flex gap-2"><x-ui.button variant="secondary" icon="calendar-days" :href="route('clinical.appointments.calendar')">Calendário</x-ui.button><x-ui.button icon="plus" :href="route('clinical.appointments.create')">Agendar</x-ui.button></div></header>
        <div class="grid gap-4 lg:grid-cols-2">@foreach($appointments as $appointment)<x-clinical.appointment-card :appointment="$appointment"/>@endforeach</div>
        {{ $appointments->links() }}
    </div>
</x-layouts.app>
