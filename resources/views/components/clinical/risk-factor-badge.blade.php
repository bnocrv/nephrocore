@props(['severity' => null, 'label' => null])
@php
    $text = $label ?: (\App\Modules\Clinical\Enums\RiskSeverity::tryFrom((string) $severity)?->label() ?: 'Risco');
    $classes = [
        'critical' => 'bg-red-100 text-red-800 border-red-200',
        'high' => 'bg-orange-100 text-orange-800 border-orange-200',
        'moderate' => 'bg-amber-100 text-amber-800 border-amber-200',
        'low' => 'bg-blue-100 text-blue-800 border-blue-200',
    ][$severity] ?? 'bg-slate-100 text-slate-700 border-slate-200';
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-[var(--nc-radius-sm)] border px-2 py-1 text-xs font-semibold {$classes}"]) }}>{{ $text }}</span>
