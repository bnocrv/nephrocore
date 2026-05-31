@props(['measurements'])
<x-ui.table :columns="['Horário','PA','FC','QB/QD','UF','Alerta']">
    @foreach($measurements as $measurement)
        <tr><td class="px-5 py-3">{{ $measurement->measured_at?->format('H:i') }}</td><td class="px-5 py-3">{{ $measurement->systolic_bp }}/{{ $measurement->diastolic_bp }}</td><td class="px-5 py-3">{{ $measurement->heart_rate }}</td><td class="px-5 py-3">{{ $measurement->blood_flow_rate }}/{{ $measurement->dialysate_flow_rate }}</td><td class="px-5 py-3">{{ $measurement->ultrafiltration_volume }}</td><td class="px-5 py-3">@if($measurement->is_critical)<x-ui.badge variant="danger">Crítico</x-ui.badge>@else<x-ui.badge>OK</x-ui.badge>@endif</td></tr>
    @endforeach
</x-ui.table>
