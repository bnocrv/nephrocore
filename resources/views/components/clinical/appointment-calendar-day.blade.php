@props(['day', 'appointments' => collect()])
<div class="min-h-40 rounded border border-slate-200 bg-white p-3">
    <p class="text-xs font-semibold uppercase text-slate-500">{{ \Carbon\Carbon::parse($day)->format('d/m') }}</p>
    <div class="mt-3 space-y-2">@forelse($appointments as $appointment)<a href="{{ route('clinical.appointments.show', $appointment) }}" class="block rounded bg-slate-50 p-2 text-xs"><strong>{{ $appointment->scheduled_at->format('H:i') }}</strong> {{ $appointment->patient?->display_name }}</a>@empty <p class="text-xs text-slate-400">Sem consultas</p>@endforelse</div>
</div>
