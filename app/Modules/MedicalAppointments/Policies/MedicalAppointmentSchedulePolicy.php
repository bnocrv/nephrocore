<?php

namespace App\Modules\MedicalAppointments\Policies;

use App\Models\User;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentSchedule;

class MedicalAppointmentSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('medical_appointment_schedules.view');
    }

    public function view(User $user, MedicalAppointmentSchedule $schedule): bool
    {
        return $user->hasPermission('medical_appointment_schedules.view') && ($user->id === $schedule->professional_user_id || ! $user->hasRole('doctor'));
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('medical_appointment_schedules.manage');
    }
}
