@props(['session'])
<x-ui.card>
    <p class="text-xs font-semibold uppercase text-slate-500">Ultrafiltração</p>
    <p class="mt-1 text-2xl font-semibold text-slate-950">{{ $session->achieved_ultrafiltration ?? '-' }} ml</p>
    <p class="text-sm text-slate-500">Meta {{ $session->target_ultrafiltration ?? '-' }} · {{ $session->uf_achievement_percent ?? '-' }}%</p>
</x-ui.card>
