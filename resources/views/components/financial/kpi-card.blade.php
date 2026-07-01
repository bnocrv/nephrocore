@props(['title', 'value', 'status' => 'neutral', 'trend' => null])

<article class="nc-card p-4">
    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $title }}</p>
    <p class="mt-2 break-words text-2xl font-bold text-slate-950">{{ $value }}</p>
    @if ($trend !== null)
        <p class="mt-1 text-xs text-slate-500">Variação: {{ number_format($trend, 2, ',', '.') }}%</p>
    @endif
</article>
