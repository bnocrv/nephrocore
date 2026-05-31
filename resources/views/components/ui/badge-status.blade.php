@props([
    'status' => 'neutral',
])

@php
    $styles = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
        'inactive' => 'bg-red-50 text-red-700 ring-red-100',
        'warning' => 'bg-amber-50 text-amber-700 ring-amber-100',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-100',
        'neutral' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 '.$styles[$status]]) }}>
    {{ $slot }}
</span>
