@props(['severity' => 'info'])

@php
    $label = ['info' => 'Informação', 'success' => 'Sucesso', 'warning' => 'Atenção', 'critical' => 'Crítica'][$severity] ?? ucfirst($severity);
    $classes = [
        'info' => 'bg-sky-50 text-sky-700 ring-sky-100',
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
        'warning' => 'bg-amber-50 text-amber-700 ring-amber-100',
        'critical' => 'bg-red-50 text-red-700 ring-red-100',
    ][$severity] ?? 'bg-slate-50 text-slate-700 ring-slate-100';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold ring-1 {$classes}"]) }}>{{ $label }}</span>
