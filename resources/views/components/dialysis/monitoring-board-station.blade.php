@props(['station'])
@php($session = $station->hemodialysisSessions->first())
<div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
    <div class="flex justify-between gap-2"><b>{{ $station->code }}</b><x-dialysis.station-status-badge :status="$station->status"/></div>
    <p class="text-xs text-slate-500">{{ $station->machine?->display_name ?? 'Sem máquina' }}</p>
    @if($session)
        <p class="mt-2 font-semibold">{{ $session->patient?->display_name }}</p>
        <x-dialysis.monitoring-vitals-strip :snapshot="$session->latestLiveSnapshot"/>
        @if($session->openMonitoringAlerts->count())<p class="mt-2 text-sm font-semibold text-amber-700">{{ $session->openMonitoringAlerts->count() }} alerta(s)</p>@endif
    @endif
</div>
