@props(['href' => '#', 'icon' => 'layers', 'label', 'active' => false, 'badge' => null])

<a href="{{ $href }}"
   class="nc-transition group flex items-center gap-3 rounded-[var(--nc-radius-sm)] px-3 py-2.5 text-sm font-semibold {{ $active ? 'bg-teal-300/14 text-white shadow-sm ring-1 ring-teal-100/15' : 'text-[var(--nc-sidebar-text)] hover:bg-white/8 hover:text-white' }}">
    <span class="flex size-9 shrink-0 items-center justify-center rounded-[var(--nc-radius-sm)] {{ $active ? 'bg-teal-300/18 text-teal-100' : 'bg-white/6 text-[var(--nc-sidebar-muted)] group-hover:text-teal-100' }}">
        <x-ui.icon :name="$icon" size="18" />
    </span>
    <span class="min-w-0 flex-1 truncate">{{ $label }}</span>
    @if ($badge)
        <span class="rounded-full bg-white/10 px-2 py-0.5 text-[11px] font-bold text-teal-100">{{ $badge }}</span>
    @endif
</a>
