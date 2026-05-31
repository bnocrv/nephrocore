@props(['status' => 'active'])

@php
    $labels = ['active' => 'Ativo', 'inactive' => 'Inativo', 'transferred' => 'Transferido', 'deceased' => 'Óbito'];
    $classes = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
        'inactive' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'transferred' => 'bg-amber-50 text-amber-700 ring-amber-100',
        'deceased' => 'bg-red-50 text-red-700 ring-red-100',
    ][$status] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold ring-1 {$classes}"]) }}>{{ $labels[$status] ?? ucfirst($status) }}</span>
