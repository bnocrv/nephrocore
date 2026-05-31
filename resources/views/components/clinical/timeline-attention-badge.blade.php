@props(['event'])

@if($event->requires_attention)
    <span class="inline-flex items-center gap-1 rounded-[var(--nc-radius-sm)] bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">
        <x-ui.icon name="bell" size="14" />
        {{ $event->attention_reason ?: 'Exige atenção' }}
    </span>
@endif
