@props(['station'])
@php($session = $station->hemodialysisSessions->first())
<div class="rounded-lg border border-slate-200 bg-white p-3">
    <div class="flex justify-between gap-2"><b>{{ $station->code }}</b><x-dialysis.station-status-badge :status="$station->status"/></div>
    <p class="mt-1 text-xs text-slate-500">{{ $station->machine?->display_name ?? 'Sem máquina' }}</p>
    @if($session)<p class="mt-2 text-sm font-semibold text-slate-900">{{ $session->patient?->display_name }}</p><x-dialysis.session-status-badge :status="$session->status"/>@endif
</div>
