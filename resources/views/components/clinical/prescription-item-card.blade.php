@props(['item', 'patient' => null, 'prescription' => null])
<div class="rounded-[var(--nc-radius-sm)] border border-slate-200 bg-white p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-slate-950">{{ $item->medication_name }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $item->generic_name ?: 'Genérico não informado' }} · {{ $item->therapeutic_class ?: 'Classe não informada' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-clinical.prescription-frequency-badge :frequency="$item->frequency" />
            <x-ui.badge variant="{{ $item->status === 'active' ? 'success' : 'warning' }}">{{ \App\Modules\Clinical\Enums\PrescriptionItemStatus::tryFrom((string) $item->status)?->label() ?? $item->status }}</x-ui.badge>
        </div>
    </div>
    <div class="mt-3 grid gap-2 text-sm text-slate-600 sm:grid-cols-3">
        <span><strong>Dose:</strong> {{ $item->formatted_dosage }}</span>
        <span><strong>Via:</strong> {{ \App\Modules\Clinical\Enums\MedicationRoute::tryFrom((string) $item->route)?->label() ?? $item->route }}</span>
        <span><strong>Duração:</strong> {{ $item->duration_value ? $item->duration_value.' '.$item->duration_unit : 'Não definida' }}</span>
    </div>
    @if($item->has_clinical_alert)<div class="mt-3"><x-clinical.prescription-clinical-alert :message="$item->alert_summary" /></div>@endif
    @if($item->instructions)<p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $item->instructions }}</p>@endif
</div>
