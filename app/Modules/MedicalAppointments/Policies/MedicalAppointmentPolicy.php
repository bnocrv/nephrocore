<?php

namespace App\Modules\MedicalAppointments\Policies;

use App\Models\User;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;

class MedicalAppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('medical_appointments.view');
    }

    public function view(User $user, MedicalAppointment $appointment): bool
    {
        return $user->hasPermission('master.protect') || $user->hasPermission('medical_appointments.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('medical_appointments.create');
    }

    public function update(User $user, MedicalAppointment $appointment): bool
    {
        return $user->hasPermission('medical_appointments.update') || ($user->id === $appointment->professional_user_id && $user->hasPermission('medical_appointments.start'));
    }

    public function start(User $user, MedicalAppointment $appointment): bool
    {
        return $user->hasPermission('medical_appointments.start') && ($user->id === $appointment->professional_user_id || $user->hasRole('master'));
    }

    public function finish(User $user, MedicalAppointment $appointment): bool
    {
        return $user->hasPermission('medical_appointments.finish') && ($user->id === $appointment->professional_user_id || $user->hasRole('master'));
    }
}
