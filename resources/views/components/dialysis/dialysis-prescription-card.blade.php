@props(['prescription'])
<x-ui.card>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase text-slate-500">v{{ $prescription->version }} · {{ $prescription->prescription_number }}</p>
            <h3 class="mt-1 font-semibold text-slate-950">{{ $prescription->title ?: 'Prescrição dialítica' }}</h3>
            <p class="text-sm text-slate-600">{{ $prescription->prescription_summary }}</p>
        </div>
        <x-dialysis.prescription-status-badge :status="$prescription->status"/>
    </div>
    <div class="mt-4"><x-dialysis.dialysis-bath-summary :prescription="$prescription"/></div>
</x-ui.card>
