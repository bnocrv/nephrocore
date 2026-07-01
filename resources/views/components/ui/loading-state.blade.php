@props(['label' => 'Carregando dados'])
<div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-[var(--nc-radius-md)] border border-[var(--nc-border)] bg-white/80 px-4 py-3 text-sm text-slate-600']) }} role="status" aria-live="polite">
    <span class="size-4 animate-spin rounded-full border-2 border-blue-700 border-t-transparent"></span><span>{{ $label }}</span>
</div>
