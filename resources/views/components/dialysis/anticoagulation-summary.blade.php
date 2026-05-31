@props(['prescription'])
<div class="text-sm text-slate-700">
    <p class="font-semibold">{{ $prescription->anticoagulation_summary }}</p>
    <p>Inicial: {{ $prescription->heparin_initial_dose ?? '-' }} · Manutenção: {{ $prescription->heparin_maintenance_dose ?? '-' }} · Parar antes: {{ $prescription->heparin_stop_before_end_minutes ?? '-' }} min</p>
</div>
