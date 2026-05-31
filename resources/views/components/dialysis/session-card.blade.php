@props(['session'])
<x-ui.card>
    <div class="flex items-start justify-between gap-3">
        <div><p class="text-xs font-semibold uppercase text-slate-500">{{ $session->session_number }}</p><h3 class="font-semibold">{{ $session->patient?->display_name }}</h3><p class="text-sm text-slate-500">{{ $session->session_date?->format('d/m/Y') }} · {{ $session->display_shift }}</p></div>
        <x-dialysis.session-status-badge :status="$session->status"/>
    </div>
</x-ui.card>
