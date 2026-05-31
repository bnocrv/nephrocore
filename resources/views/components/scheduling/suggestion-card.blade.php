@props(['suggestion'])
<article class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
    <div class="flex items-center justify-between">
        <h3 class="font-semibold text-slate-900">{{ $suggestion->suggestion_type?->label() ?? 'Sugestão' }}</h3>
        <span class="rounded-full bg-white px-2 py-1 text-xs font-semibold text-emerald-700">Score {{ $suggestion->score }}</span>
    </div>
    <p class="mt-2 text-sm text-slate-600">{{ $suggestion->reason ?: 'Alternativa gerada pelo motor.' }}</p>
    <p class="mt-3 text-sm font-medium text-slate-800">{{ $suggestion->suggested_start_at?->format('d/m/Y H:i') }} - {{ $suggestion->suggested_end_at?->format('H:i') }}</p>
</article>
