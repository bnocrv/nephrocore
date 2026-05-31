@props(['card'])
<div class="rounded-[var(--nc-radius-md)] border border-slate-200 bg-white p-4 shadow-sm">
    <p class="text-xs font-semibold uppercase text-slate-500">{{ $card['label'] }}</p>
    <p class="mt-2 text-2xl font-bold text-slate-950">{{ $card['value'] }}</p>
</div>
