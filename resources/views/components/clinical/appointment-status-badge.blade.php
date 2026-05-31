@props(['status'])
@php($variant = match((string) $status) {'completed' => 'success', 'cancelled', 'no_show' => 'danger', 'in_progress' => 'info', 'checked_in', 'confirmed' => 'warning', default => 'neutral'})
<x-ui.badge :variant="$variant">{{ \App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus::tryFrom((string) $status)?->label() ?? 'Agendada' }}</x-ui.badge>
