@props(['severity' => null, 'status' => null])
@php
    $label = \App\Modules\Clinical\Enums\ClinicalConditionSeverity::tryFrom((string) $severity)?->label() ?: \App\Modules\Clinical\Enums\ClinicalConditionStatus::tryFrom((string) $status)?->label() ?: 'Sem gravidade';
    $classes = [
        'critical' => 'bg-red-100 text-red-800 border-red-200',
        'severe' => 'bg-orange-100 text-orange-800 border-orange-200',
        'moderate' => 'bg-amber-100 text-amber-800 border-amber-200',
        'mild' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
    ][$severity] ?? 'bg-slate-100 text-slate-700 border-slate-200';
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-[var(--nc-radius-sm)] border px-2 py-1 text-xs font-semibold {$classes}"]) }}>{{ $label }}</span>
