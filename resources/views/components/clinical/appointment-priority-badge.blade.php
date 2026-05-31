@props(['priority'])
@php($variant = match((string) $priority) {'urgent' => 'danger', 'priority' => 'warning', default => 'neutral'})
<x-ui.badge :variant="$variant">{{ \App\Modules\MedicalAppointments\Enums\MedicalAppointmentPriority::tryFrom((string) $priority)?->label() ?? 'Rotina' }}</x-ui.badge>
