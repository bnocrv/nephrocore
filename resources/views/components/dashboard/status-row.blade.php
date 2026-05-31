@props(['label', 'value', 'status' => 'success', 'icon' => 'check-circle'])

@php
    $colors = [
        'success' => 'text-emerald-700 bg-emerald-50',
        'info' => 'text-sky-700 bg-sky-50',
        'warning' => 'text-amber-700 bg-amber-50',
        'neutral' => 'text-slate-700 bg-slate-100',
    ][$status] ?? 'text-emerald-700 bg-emerald-50';
@endphp

<div class="flex items-center justify-between gap-4 rounded-[var(--nc-radius-sm)] border border-slate-100 bg-white px-4 py-3">
    <div class="flex min-w-0 items-center gap-3">
        <span class="flex size-9 items-center justify-center rounded-[var(--nc-radius-sm)] {{ $colors }}">
            <x-ui.icon :name="$icon" size="17" />
        </span>
        <span class="truncate text-sm font-semibold text-slate-700">{{ $label }}</span>
    </div>
    <span class="text-sm font-bold text-slate-950">{{ $value }}</span>
</div>
