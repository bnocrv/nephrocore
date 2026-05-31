@props(['severity'])
@php($label = \App\Modules\Clinical\Enums\DiagnosisSeverity::tryFrom((string) $severity)?->label() ?? 'Não definida')
@php($tone = match((string) $severity) {'critical' => 'bg-red-50 text-red-700 ring-red-200', 'severe' => 'bg-orange-50 text-orange-700 ring-orange-200', 'moderate' => 'bg-amber-50 text-amber-700 ring-amber-200', 'mild' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', default => 'bg-slate-50 text-slate-600 ring-slate-200'})
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {$tone}"]) }}>{{ $label }}</span>
