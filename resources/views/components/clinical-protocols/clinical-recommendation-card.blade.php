@props(['execution'])
<x-ui.card>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase text-slate-500">{{ $execution->patient?->display_name }}</p>
            <h3 class="text-base font-semibold text-slate-950">{{ $execution->protocol?->name }}</h3>
        </div>
        <x-clinical-protocols.clinical-priority-badge :priority="$execution->protocol?->priority"/>
    </div>
    <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $execution->recommendation }}</p>
    <p class="mt-3 text-xs text-slate-500">{{ $execution->triggered_at?->format('d/m/Y H:i') }} · {{ $execution->display_status }}</p>
    {{ $slot }}
</x-ui.card>
