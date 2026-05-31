@props(['frequency'])
<x-ui.badge variant="info">{{ \App\Modules\Clinical\Enums\MedicationFrequency::tryFrom((string) $frequency)?->label() ?? $frequency }}</x-ui.badge>
