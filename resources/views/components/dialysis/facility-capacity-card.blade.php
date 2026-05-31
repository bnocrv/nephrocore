@props(['label', 'value', 'icon' => 'activity', 'tone' => 'slate'])
<div class="rounded-[var(--nc-radius)] border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex items-center justify-between"><p class="text-xs font-semibold uppercase text-slate-500">{{ $label }}</p><x-ui.icon :name="$icon" size="18" class="text-slate-500"/></div>
    <p class="mt-3 text-3xl font-semibold text-slate-950">{{ $value }}</p>
</div>
