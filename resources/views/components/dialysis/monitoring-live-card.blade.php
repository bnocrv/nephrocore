@props(['session'])
@php($snapshot = $session->latestLiveSnapshot)
<x-ui.card>
    <div class="flex items-start justify-between gap-3"><div><p class="text-xs font-semibold uppercase text-slate-500">{{ $session->session_number }}</p><h3 class="font-semibold">{{ $session->patient?->display_name }}</h3><p class="text-sm text-slate-500">{{ $session->station?->code }} · {{ $session->machine?->display_name }}</p></div><x-ui.badge :variant="$snapshot?->status === 'critical' ? 'danger' : ($snapshot?->status === 'attention' ? 'warning' : 'success')">{{ $snapshot?->live_status_label ?? 'Sem snapshot' }}</x-ui.badge></div>
    <div class="mt-4"><x-dialysis.monitoring-vitals-strip :snapshot="$snapshot"/></div>
</x-ui.card>
