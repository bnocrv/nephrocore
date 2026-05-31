@props(['patient', 'summary'])
<x-ui.card title="Histórico Clínico Consolidado" subtitle="Timeline central da jornada do paciente.">
    <div class="grid gap-3 sm:grid-cols-3">
        <x-clinical.patient-metric-card label="Críticos" :value="$summary['critical_count']" icon="alert-triangle" />
        <x-clinical.patient-metric-card label="Alertas" :value="$summary['alert_count']" icon="bell" />
        <x-clinical.patient-metric-card label="Fixados" :value="$summary['pinned']->count()" icon="file-heart" />
    </div>
    <div class="mt-4 space-y-3">
        @forelse($summary['latest'] as $event)
            <div class="rounded-[var(--nc-radius-sm)] border border-[var(--nc-border)] p-3">
                <div class="flex items-start justify-between gap-3">
                    <div><p class="text-sm font-semibold text-slate-950">{{ $event->title }}</p><p class="mt-1 text-xs text-slate-500">{{ $event->human_category }} · {{ $event->formatted_occurred_at }}</p></div>
                    <x-clinical.timeline-severity-badge :severity="$event->severity" />
                </div>
            </div>
        @empty
            <x-clinical.timeline-empty-state />
        @endforelse
    </div>
    <div class="mt-4 flex flex-wrap gap-3">
        <x-ui.button :href="route('clinical.patients.timeline.index', $patient)" variant="secondary" icon="file-heart">Ver Timeline Completa</x-ui.button>
        @can('create', [\App\Modules\Clinical\Models\PatientTimelineEvent::class, $patient])
            <x-ui.button :href="route('clinical.patients.timeline.create', $patient)" icon="plus">Novo evento</x-ui.button>
        @endcan
    </div>
</x-ui.card>
