@props(['appointment'])
<x-ui.card>
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase text-slate-500">{{ $appointment->scheduled_at?->format('d/m/Y H:i') }}</p>
            <h3 class="font-semibold text-slate-950">{{ $appointment->patient?->display_name }}</h3>
            <p class="text-sm text-slate-500">{{ $appointment->display_type }} · {{ $appointment->professional?->full_name }}</p>
        </div>
        <div class="flex flex-col items-end gap-2"><x-clinical.appointment-status-badge :status="$appointment->status"/><x-clinical.appointment-priority-badge :priority="$appointment->priority"/></div>
    </div>
    <p class="mt-3 text-sm text-slate-600">{{ $appointment->reason ?: $appointment->clinical_indication }}</p>
    <x-ui.button class="mt-4" size="sm" variant="secondary" :href="route('clinical.appointments.show', $appointment)" icon="calendar-clock">Abrir</x-ui.button>
</x-ui.card>
