@props(['provider'])
<x-ui.card :title="$provider->trade_name ?: $provider->legal_name" :subtitle="$provider->ans_code ? 'ANS '.$provider->ans_code : $provider->typeLabel()">
    <div class="flex flex-wrap gap-2">
        <x-billing.insurance-status-badge :active="$provider->active" />
        <x-billing.coverage-badge :enabled="$provider->supports_tiss">TISS</x-billing.coverage-badge>
        <x-billing.coverage-badge :enabled="$provider->supports_authorization">Autorização</x-billing.coverage-badge>
    </div>
</x-ui.card>
