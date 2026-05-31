@props(['machine'])
@php($maintenanceDue = $machine->next_preventive_maintenance_at && $machine->next_preventive_maintenance_at->isPast())
@php($calibrationDue = $machine->next_calibration_at && $machine->next_calibration_at->isPast())
@if($maintenanceDue || $calibrationDue || $machine->blocked)
    <div class="rounded-[var(--nc-radius-sm)] border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
        {{ $machine->blocked ? 'Máquina bloqueada: '.$machine->block_reason : ($maintenanceDue ? $machine->maintenance_status : $machine->calibration_status) }}
    </div>
@endif
