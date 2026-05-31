@props(['severity'])
@php($value = $severity?->value ?? $severity)
@php($tone = ['critical' => 'bg-red-100 text-red-700','high' => 'bg-orange-100 text-orange-700','moderate' => 'bg-amber-100 text-amber-700','low' => 'bg-blue-100 text-blue-700'][$value] ?? 'bg-slate-100 text-slate-700')
<span class="inline-flex rounded px-2 py-1 text-xs font-semibold {{ $tone }}">{{ $severity?->label() ?? $value }}</span>
