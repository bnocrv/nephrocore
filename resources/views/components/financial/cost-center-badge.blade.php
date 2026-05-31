@props(['costCenter'])
<span {{ $attributes->class('inline-flex items-center rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700') }}>{{ $costCenter?->name ?? 'Sem centro' }}</span>
