@props(['source' => 'Manual'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-600']) }}>
    <x-ui.icon name="layers" size="14" />
    {{ $source }}
</span>
