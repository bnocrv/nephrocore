<x-layouts.app title="Agenda Médica" active="clinical">
    <div class="space-y-6">
        <x-ui.page-intro eyebrow="Agenda clínica" title="Consultas e retornos" description="Acompanhe agendamentos, encaixes, atrasos, check-in e conclusão do atendimento." icon="calendar-check">
            <x-ui.button variant="secondary" icon="calendar-days" :href="route('clinical.appointments.calendar')">Calendário</x-ui.button>
            <x-ui.button icon="plus" :href="route('clinical.appointments.create')">Agendar</x-ui.button>
        </x-ui.page-intro>
        <div class="grid gap-4 lg:grid-cols-2">@forelse($appointments as $appointment)<x-clinical.appointment-card :appointment="$appointment"/>@empty<x-ui.empty-state icon="calendar-days" title="Sem consultas" description="Nenhuma consulta encontrada para os filtros atuais." />@endforelse</div>
        {{ $appointments->links() }}
    </div>
</x-layouts.app>
