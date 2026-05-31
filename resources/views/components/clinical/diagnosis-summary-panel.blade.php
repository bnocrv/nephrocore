@props(['summary'])
<x-ui.card title="Resumo Diagnóstico" subtitle="Visão consolidada para prontuário e evolução.">
    <div class="grid gap-3 md:grid-cols-4">
        <x-clinical.patient-metric-card label="Ativos" :value="$summary['active']->count()" icon="activity" />
        <x-clinical.patient-metric-card label="Hipóteses" :value="$summary['hypotheses']->count()" icon="help-circle" />
        <x-clinical.patient-metric-card label="Alertas" :value="$summary['alerts']->count()" icon="shield-alert" />
        <x-clinical.patient-metric-card label="Nefrológicos" :value="$summary['nephrology']->count()" icon="stethoscope" />
    </div>
    @if($summary['primary'])
        <div class="mt-4"><x-clinical.diagnosis-card :diagnosis="$summary['primary']" /></div>
    @endif
</x-ui.card>
