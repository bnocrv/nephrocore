<?php

namespace App\Modules\MedicalAppointments\Policies;

use App\Models\User;

class MedicalAppointmentBlockPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('medical_appointment_blocks.view');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('medical_appointment_blocks.manage');
    }
}
