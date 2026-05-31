@props(['event'])

@if($event->reviewed_at)
    <span class="inline-flex items-center gap-1 rounded-[var(--nc-radius-sm)] bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
        <x-ui.icon name="check-circle" size="14" />
        Revisado
    </span>
@else
    <span class="inline-flex items-center gap-1 rounded-[var(--nc-radius-sm)] bg-slate-50 px-2 py-1 text-xs font-semibold text-slate-600 ring-1 ring-slate-200">
        <x-ui.icon name="clock" size="14" />
        Não revisado
    </span>
@endif
