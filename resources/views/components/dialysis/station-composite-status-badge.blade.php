@props(['status'])

@php
    $value = is_array($status) ? ($status['value'] ?? 'available') : (string) $status;
    $label = is_array($status) ? ($status['label'] ?? $value) : $value;
    $classes = [
        'available' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'waiting_patient' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'in_session' => 'bg-teal-50 text-teal-700 ring-teal-200',
        'attention' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'critical' => 'bg-red-50 text-red-700 ring-red-200',
        'completed' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'maintenance' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'blocked' => 'bg-zinc-100 text-zinc-700 ring-zinc-300',
        'offline' => 'bg-zinc-100 text-zinc-500 ring-zinc-300',
    ][$value] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold ring-1 {$classes}"]) }} data-status-badge>{{ $label }}</span>
