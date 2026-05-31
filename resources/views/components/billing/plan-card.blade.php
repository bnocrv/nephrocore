@props(['plan'])
<x-ui.card :title="$plan->name" :subtitle="$plan->provider?->trade_name ?: $plan->provider?->legal_name">
    <div class="flex flex-wrap gap-2">
        <x-billing.insurance-status-badge :active="$plan->active" />
        <x-billing.coverage-badge :coverage="$plan->coverageLabel()" />
        <x-billing.coverage-badge :enabled="$plan->dialysis_coverage">HD</x-billing.coverage-badge>
    </div>
</x-ui.card>
