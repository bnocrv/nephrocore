@props(['item'])

<div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4">
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm font-semibold text-slate-700">{{ $item['label'] ?? 'Fluxo' }}</p>
        <span class="text-xl font-bold text-slate-950">{{ $item['count'] ?? 0 }}</span>
    </div>
    <p class="mt-2 text-xs text-slate-500">{{ $item['description'] ?? '' }}</p>
</div>
