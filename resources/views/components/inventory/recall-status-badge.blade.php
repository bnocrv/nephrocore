@props(['status'])
@php($value = $status?->value ?? $status)
@php($tone = ['open' => 'bg-red-100 text-red-700','investigating' => 'bg-amber-100 text-amber-700','quarantining' => 'bg-orange-100 text-orange-700','completed' => 'bg-emerald-100 text-emerald-700','cancelled' => 'bg-slate-100 text-slate-700'][$value] ?? 'bg-slate-100 text-slate-700')
<span class="inline-flex rounded px-2 py-1 text-xs font-semibold {{ $tone }}">{{ $status?->label() ?? $value }}</span>
