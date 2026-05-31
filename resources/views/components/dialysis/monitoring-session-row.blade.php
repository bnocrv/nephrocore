@props(['session'])
<tr>
    <td class="px-5 py-4 font-semibold">{{ $session->patient?->display_name }}</td>
    <td class="px-5 py-4">{{ $session->station?->code }} · {{ $session->machine?->display_name }}</td>
    <td class="px-5 py-4"><x-dialysis.monitoring-vitals-strip :snapshot="$session->latestLiveSnapshot"/></td>
    <td class="px-5 py-4">{{ $session->openMonitoringAlerts->count() }}</td>
    <td class="px-5 py-4"><x-ui.button size="sm" variant="secondary" :href="route('dialysis.monitoring.sessions.show', $session)">Abrir</x-ui.button></td>
</tr>
