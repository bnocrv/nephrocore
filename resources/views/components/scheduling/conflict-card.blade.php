@props(['conflict'])
<article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h3 class="font-semibold text-slate-900">{{ $conflict->title }}</h3>
            <p class="mt-1 text-sm text-slate-600">{{ $conflict->description ?: 'Sem descrição adicional.' }}</p>
        </div>
        <x-scheduling.conflict-severity-badge :severity="$conflict->severity" />
    </div>
    <dl class="mt-4 grid gap-2 text-xs text-slate-500 md:grid-cols-3">
        <div><dt>Contexto</dt><dd class="font-medium text-slate-700">{{ $conflict->context_type?->label() ?? $conflict->context_type }}</dd></div>
        <div><dt>Início</dt><dd class="font-medium text-slate-700">{{ $conflict->starts_at?->format('d/m/Y H:i') ?: '-' }}</dd></div>
        <div><dt>Status</dt><dd class="font-medium text-slate-700">{{ $conflict->status?->label() ?? $conflict->status }}</dd></div>
    </dl>
</article>
