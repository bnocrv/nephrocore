<?php

namespace App\Modules\MedicalAppointments\Services;

use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentBlock;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentSchedule;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MedicalAppointmentSearchService
{
    public function appointments(array $filters = []): LengthAwarePaginator
    {
        return MedicalAppointment::query()
            ->with(['patient', 'professional'])
            ->forCurrentUnit()
            ->when($filters['professional_user_id'] ?? null, fn ($query, $id) => $query->where('professional_user_id', $id))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['date'] ?? null, fn ($query, string $date) => $query->whereDate('scheduled_at', $date))
            ->orderBy('scheduled_at')
            ->paginate(15)
            ->withQueryString();
    }

    public function schedules(): LengthAwarePaginator
    {
        return MedicalAppointmentSchedule::query()->with('professional')->forCurrentUnit()->orderBy('name')->paginate(15);
    }

    public function blocks(): LengthAwarePaginator
    {
        return MedicalAppointmentBlock::query()->with('professional')->forCurrentUnit()->latest('starts_at')->paginate(15);
    }
}
