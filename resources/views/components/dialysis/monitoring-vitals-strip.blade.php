@props(['snapshot'])
<div class="grid gap-2 text-sm md:grid-cols-5">
    <span><b>PA</b> {{ $snapshot?->systolic_bp ?? '-' }}/{{ $snapshot?->diastolic_bp ?? '-' }}</span>
    <span><b>FC</b> {{ $snapshot?->heart_rate ?? '-' }}</span>
    <span><b>Temp</b> {{ $snapshot?->temperature ?? '-' }}</span>
    <span><b>QB/QD</b> {{ $snapshot?->blood_flow_rate ?? '-' }}/{{ $snapshot?->dialysate_flow_rate ?? '-' }}</span>
    <span><b>UF</b> {{ $snapshot?->ultrafiltration_volume ?? '-' }}</span>
</div>
