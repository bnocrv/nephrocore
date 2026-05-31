@props(['status'])
@php($variant = match((string) $status) { 'finalized'=>'success', 'draft'=>'warning', 'suspended'=>'warning', 'cancelled'=>'danger', 'completed'=>'info', default=>'neutral' })
@php($label = \App\Modules\Clinical\Enums\MedicalPrescriptionStatus::tryFrom((string) $status)?->label() ?? 'Indefinida')
<x-ui.badge :variant="$variant" dot>{{ $label }}</x-ui.badge>
