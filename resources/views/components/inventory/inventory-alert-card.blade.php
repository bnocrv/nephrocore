@props(['alert'])
<div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
    <p class="text-sm font-bold text-slate-950">{{ $alert['title'] ?? 'Alerta' }}</p>
    <p class="mt-1 text-sm text-slate-600">{{ $alert['message'] ?? '' }}</p>
</div>
