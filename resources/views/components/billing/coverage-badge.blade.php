@props(['coverage' => null, 'enabled' => null])
@php($text = $coverage ?: ($enabled ? 'Coberto' : 'Sem cobertura'))
@php($ok = $enabled ?? in_array($coverage, ['full','dialysis','outpatient','inpatient'], true))
<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 '.($ok ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : 'bg-amber-50 text-amber-700 ring-amber-100')]) }}>{{ $text }}</span>
