<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Models\HemodialysisSession;

class HemodialysisSessionSearchService
{
    public function sessions(array $filters = [])
    {
        return HemodialysisSession::query()->with(['patient', 'room', 'station', 'machine'])->forCurrentUnit()
            ->when($filters['date'] ?? null, fn ($q, $date) => $q->whereDate('session_date', $date))
            ->when($filters['shift'] ?? null, fn ($q, $shift) => $q->where('shift', $shift))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['room_id'] ?? null, fn ($q, $room) => $q->where('room_id', $room))
            ->when($filters['machine_id'] ?? null, fn ($q, $machine) => $q->where('machine_id', $machine))
            ->when($filters['patient'] ?? null, fn ($q, $term) => $q->whereHas('patient', fn ($p) => $p->where('full_name', 'like', "%{$term}%")->orWhere('registration_number', 'like', "%{$term}%")))
            ->when($filters['incident'] ?? null, fn ($q) => $q->withIncidents())
            ->when($filters['review'] ?? null, fn ($q) => $q->requiringMedicalReview())
            ->latest('session_date')->latest('scheduled_start_at')->paginate(20)->withQueryString();
    }
}
