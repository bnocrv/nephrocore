@props(['level'])
@php($value = $level?->value ?? $level)
@php($classes = ['expired' => 'bg-red-100 text-red-800', 'critical' => 'bg-orange-100 text-orange-800', 'warning' => 'bg-amber-100 text-amber-800', 'info' => 'bg-blue-100 text-blue-800'][$value] ?? 'bg-slate-100 text-slate-700')
<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-2 py-0.5 text-xs font-semibold '.$classes]) }}>{{ method_exists($level, 'label') ? $level->label() : ucfirst((string) $value) }}</span>
