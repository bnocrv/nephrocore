@props(['severity' => 'info'])
@php($tone = ['critical' => 'bg-red-100 text-red-700', 'blocking' => 'bg-orange-100 text-orange-700', 'warning' => 'bg-amber-100 text-amber-700', 'info' => 'bg-blue-100 text-blue-700'][$severity instanceof \BackedEnum ? $severity->value : $severity] ?? 'bg-slate-100 text-slate-700')
<span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $tone }}">{{ $severity instanceof \BackedEnum ? $severity->label() : ucfirst((string) $severity) }}</span>
