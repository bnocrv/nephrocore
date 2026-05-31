@props(['status'])
@php($enum = \App\Modules\Dialysis\Enums\DialysisMachineStatus::tryFrom((string) $status))
@php($variant = match((string) $status) {'available' => 'success', 'in_use' => 'info', 'maintenance', 'calibration', 'disinfection' => 'warning', 'blocked', 'inactive', 'retired' => 'danger', default => 'neutral'})
<x-ui.badge :variant="$variant">{{ $enum?->label() ?? 'Status' }}</x-ui.badge>
