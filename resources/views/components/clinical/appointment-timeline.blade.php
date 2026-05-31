@props(['appointment'])
<div class="space-y-2 text-sm text-slate-600">
    <p>Agendada: {{ $appointment->scheduled_at?->format('d/m/Y H:i') }}</p>
    <p>Check-in: {{ $appointment->checked_in_at?->format('d/m/Y H:i') ?? '-' }}</p>
    <p>Início: {{ $appointment->started_at?->format('d/m/Y H:i') ?? '-' }}</p>
    <p>Fim: {{ $appointment->finished_at?->format('d/m/Y H:i') ?? '-' }}</p>
</div>
