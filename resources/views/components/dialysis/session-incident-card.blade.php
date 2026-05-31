@props(['incident'])
<x-ui.card>
    <div class="flex items-start justify-between gap-3"><div><h3 class="font-semibold">{{ $incident->title }}</h3><p class="text-sm text-slate-600">{{ $incident->description }}</p></div><x-ui.badge :variant="$incident->severity === 'critical' ? 'danger' : 'warning'">{{ $incident->display_severity }}</x-ui.badge></div>
</x-ui.card>
