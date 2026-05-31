<?php

namespace App\Modules\MedicalAppointments\Services;

use App\Modules\MedicalAppointments\Enums\MedicalAppointmentPriority;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;

class MedicalAppointmentDashboardService
{
    public function metrics(): array
    {
        return [
            'today' => MedicalAppointment::query()->forCurrentUnit()->today()->count(),
            'late' => MedicalAppointment::query()->forCurrentUnit()->where('scheduled_at', '<', now())->whereIn('status', [MedicalAppointmentStatus::Scheduled->value, MedicalAppointmentStatus::Confirmed->value])->count(),
            'waiting_check_in' => MedicalAppointment::query()->forCurrentUnit()->where('status', MedicalAppointmentStatus::Confirmed->value)->today()->count(),
            'in_progress' => MedicalAppointment::query()->forCurrentUnit()->where('status', MedicalAppointmentStatus::InProgress->value)->count(),
            'recent_no_show' => MedicalAppointment::query()->forCurrentUnit()->where('status', MedicalAppointmentStatus::NoShow->value)->where('no_show_at', '>=', now()->subDays(7))->count(),
            'urgent_fit' => MedicalAppointment::query()->forCurrentUnit()->where('priority', MedicalAppointmentPriority::Urgent->value)->whereDate('scheduled_at', today())->count(),
            'by_professional' => MedicalAppointment::query()->forCurrentUnit()->today()->selectRaw('professional_user_id, count(*) as total')->groupBy('professional_user_id')->pluck('total', 'professional_user_id')->all(),
        ];
    }
}
