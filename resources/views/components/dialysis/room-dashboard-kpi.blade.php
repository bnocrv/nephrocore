@props(['keyName', 'kpi'])

@php
    $icons = [
        'occupancy' => 'activity',
        'sessions_in_progress' => 'heart-pulse',
        'free_stations' => 'check-circle',
        'machines_in_use' => 'cpu',
        'active_alerts' => 'bell',
        'critical_events' => 'alert-triangle',
        'pending_medical_reviews' => 'stethoscope',
        'completed_in_shift' => 'calendar-check',
    ];
@endphp

<article class="nc-card p-4" data-room-dashboard-kpi="{{ $keyName }}">
    <div class="flex items-center justify-between gap-3">
        <p class="text-xs font-bold uppercase tracking-normal text-slate-500">{{ $kpi['label'] ?? $keyName }}</p>
        <span class="flex size-9 shrink-0 items-center justify-center rounded-[var(--nc-radius-sm)] bg-blue-50 text-blue-700">
            <x-ui.icon :name="$icons[$keyName] ?? 'activity'" size="17" />
        </span>
    </div>
    <p class="mt-3 text-2xl font-bold text-slate-950" data-kpi-value>{{ $kpi['value'] ?? 0 }}</p>
</article>
