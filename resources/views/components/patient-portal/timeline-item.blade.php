@props(['event'])
<div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4">
    <p class="text-sm font-semibold text-slate-950">{{ $event->title }}</p>
    <p class="mt-1 text-sm leading-6 text-slate-600">{{ $event->patient_friendly_summary ?: $event->summary ?: 'Registro liberado pela equipe.' }}</p>
    <p class="mt-2 text-xs text-slate-500">{{ $event->event_occurred_at?->format('d/m/Y H:i') }}</p>
</div>
