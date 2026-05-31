@props(['statuses'])

<div class="flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
    @foreach($statuses as $status)
        <x-dialysis.station-composite-status-badge :status="['value' => $status->value, 'label' => $status->label()]" />
    @endforeach
</div>
