@props(['score' => null])
@php($scoreValue = $score !== null ? (float) $score : 0)
<div class="flex items-center gap-3">
    <div class="grid h-16 w-16 place-items-center rounded-full border-4 border-emerald-200 bg-white text-lg font-semibold text-slate-950" data-adequacy-ring data-score="{{ $scoreValue }}">{{ $score !== null ? number_format($scoreValue, 0) : '—' }}</div>
    <div><p class="text-xs font-semibold uppercase text-slate-500">Score</p><p class="text-sm text-slate-600">Adequação global 0-100</p></div>
</div>
