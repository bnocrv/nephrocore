@props(['item'])

<div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 shadow-sm">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-normal text-slate-500">{{ $item['label'] ?? 'KPI' }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-950">{{ $item['value'] ?? 0 }}</p>
        </div>
        <span class="rounded-full bg-{{ $item['tone'] ?? 'slate' }}-50 px-2 py-1 text-xs font-semibold text-{{ $item['tone'] ?? 'slate' }}-700">{{ $item['detail'] ?? 'real' }}</span>
    </div>
</div>
