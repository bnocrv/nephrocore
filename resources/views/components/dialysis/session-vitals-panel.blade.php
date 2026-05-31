@props(['session'])
<div class="grid gap-3 md:grid-cols-2">
    <x-ui.card><p class="text-xs font-semibold uppercase text-slate-500">Pré</p><p class="text-sm">PA {{ $session->pre_systolic_bp ?? '-' }}/{{ $session->pre_diastolic_bp ?? '-' }} · FC {{ $session->pre_heart_rate ?? '-' }} · Peso {{ $session->pre_weight ?? '-' }}</p></x-ui.card>
    <x-ui.card><p class="text-xs font-semibold uppercase text-slate-500">Pós</p><p class="text-sm">PA {{ $session->post_systolic_bp ?? '-' }}/{{ $session->post_diastolic_bp ?? '-' }} · FC {{ $session->post_heart_rate ?? '-' }} · Peso {{ $session->post_weight ?? '-' }}</p></x-ui.card>
</div>
