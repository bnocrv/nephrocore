@props(['event'])
<div class="border border-slate-200 bg-white p-3">
    <p class="font-semibold text-slate-900">{{ $event->patient?->full_name ?? 'Paciente não identificado' }}</p>
    <p class="text-sm text-slate-600">Qtd. {{ $event->quantity }} · {{ optional($event->occurred_at)->format('d/m/Y H:i') }}</p>
    @if($event->hemodialysisSession)<p class="text-xs text-slate-500">Sessão {{ $event->hemodialysisSession->session_number }}</p>@endif
</div>
