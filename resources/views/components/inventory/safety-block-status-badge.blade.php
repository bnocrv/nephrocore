@props(['status'])
@php($value = $status?->value ?? $status)
@php($classes = ['active' => 'bg-red-100 text-red-800', 'released' => 'bg-emerald-100 text-emerald-800', 'disposed' => 'bg-slate-200 text-slate-800', 'cancelled' => 'bg-slate-100 text-slate-600'][$value] ?? 'bg-slate-100 text-slate-700')
<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-2 py-0.5 text-xs font-semibold '.$classes]) }}>{{ method_exists($status, 'label') ? $status->label() : ucfirst((string) $value) }}</span>
