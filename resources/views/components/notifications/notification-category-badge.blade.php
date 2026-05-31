@props(['category' => 'system'])

@php
    $label = [
        'system' => 'Sistema',
        'security' => 'Segurança',
        'administration' => 'Administração',
        'compliance' => 'Compliance',
        'clinical' => 'Clínico',
        'dialysis' => 'Hemodiálise',
        'billing' => 'Faturamento',
        'inventory' => 'Estoque',
    ][$category] ?? ucfirst($category);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700']) }}>{{ $label }}</span>
