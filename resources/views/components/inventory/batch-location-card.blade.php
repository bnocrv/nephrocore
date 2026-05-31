@props(['event'])
<div class="border border-slate-200 bg-white p-3">
    <p class="font-semibold text-slate-900">{{ $event->location?->name ?? 'Local não informado' }}</p>
    <p class="text-sm text-slate-600">{{ $event->batch?->batch_number }} · {{ optional($event->occurred_at)->format('d/m/Y H:i') }}</p>
</div>
