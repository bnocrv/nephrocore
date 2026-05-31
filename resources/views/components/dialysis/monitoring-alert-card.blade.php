@props(['alert'])
<x-ui.card>
    <div class="flex items-start justify-between gap-3">
        <div><p class="text-xs font-semibold uppercase text-slate-500">{{ $alert->display_type }}</p><h3 class="font-semibold text-slate-950">{{ $alert->title }}</h3><p class="text-sm text-slate-600">{{ $alert->message }}</p></div>
        <x-dialysis.monitoring-alert-badge :level="$alert->alert_level"/>
    </div>
    <p class="mt-3 text-xs text-slate-500">{{ $alert->triggered_at?->format('d/m/Y H:i') }} · {{ $alert->display_status }}</p>
</x-ui.card>
