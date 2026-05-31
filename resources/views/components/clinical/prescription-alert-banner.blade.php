@props(['prescription'])
@if($prescription?->has_alert)
    <x-ui.alert type="warning" title="Alertas clínicos da prescrição">
        <span class="whitespace-pre-line">{{ $prescription->alert_summary }}</span>
    </x-ui.alert>
@endif
