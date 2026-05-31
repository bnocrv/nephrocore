@props(['score'=>0])
@php($tone=$score>=60?'bg-emerald-100 text-emerald-800':($score>=35?'bg-amber-100 text-amber-800':'bg-slate-100 text-slate-700'))
<span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $tone }}">{{ $score }}%</span>
