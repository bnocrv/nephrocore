@props(['level'])
@php($enum = \App\Modules\Dialysis\Enums\MonitoringAlertLevel::tryFrom((string) $level))
@php($variant = match((string) $level) {'critical' => 'danger', 'warning' => 'warning', default => 'info'})
<x-ui.badge :variant="$variant">{{ $enum?->label() ?? 'Alerta' }}</x-ui.badge>
