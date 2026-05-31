@props(['status'])
@php($enum = \App\Modules\Dialysis\Enums\DialysisPrescriptionStatus::tryFrom((string) $status))
@php($variant = match((string) $status) {'active' => 'success', 'draft' => 'warning', 'expired', 'cancelled' => 'danger', 'suspended', 'replaced' => 'neutral', default => 'neutral'})
<x-ui.badge :variant="$variant">{{ $enum?->label() ?? 'Prescrição' }}</x-ui.badge>
