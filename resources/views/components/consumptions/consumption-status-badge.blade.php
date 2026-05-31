@props(['status'])
@php($value = $status instanceof \BackedEnum ? $status->value : $status)
@php($label = $status instanceof \BackedEnum && method_exists($status, 'label') ? $status->label() : str($value)->headline())
<span {{ $attributes->class(['inline-flex items-center rounded px-2 py-0.5 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => in_array($value, ['confirmed','returned']), 'bg-amber-50 text-amber-700' => in_array($value, ['draft','pending_validation','partially_returned']), 'bg-red-50 text-red-700' => in_array($value, ['cancelled']), 'bg-slate-100 text-slate-700' => ! in_array($value, ['confirmed','returned','draft','pending_validation','partially_returned','cancelled'])]) }}>{{ $label }}</span>
