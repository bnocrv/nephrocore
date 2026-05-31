<?php

namespace App\Modules\MedicalAppointments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicalAppointmentAvailabilityController extends Controller
{
    public function __invoke(Request $request, MedicalAppointmentAvailabilityService $availability): JsonResponse
    {
        abort_unless($request->user()?->hasPermission('medical_appointments.view'), 403);
        $data = $request->validate(['professional_user_id' => ['required', 'integer', 'exists:users,id'], 'date' => ['required', 'date'], 'unit_id' => ['nullable', 'integer', 'exists:units,id']]);

        return response()->json(['slots' => $availability->availableSlots((int) ($data['unit_id'] ?? session('current_unit_id')), (int) $data['professional_user_id'], $data['date'])->map(fn ($slot) => ['starts_at' => $slot['starts_at']->toIso8601String(), 'ends_at' => $slot['ends_at']->toIso8601String(), 'available' => $slot['available'], 'busy' => $slot['busy'], 'blocked' => $slot['blocked']])->values()]);
    }
}
