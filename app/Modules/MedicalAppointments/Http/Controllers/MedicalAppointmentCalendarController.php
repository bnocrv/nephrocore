<?php

namespace App\Modules\MedicalAppointments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicalAppointmentCalendarController extends Controller
{
    public function __invoke(Request $request): View
    {
        $date = $request->date('date') ?: today();
        $appointments = MedicalAppointment::query()->with(['patient', 'professional'])->forCurrentUnit()->whereBetween('scheduled_at', [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()])->orderBy('scheduled_at')->get()->groupBy(fn ($appointment) => $appointment->scheduled_at->toDateString());

        return view('pages.clinical.appointments.calendar', ['date' => $date, 'appointments' => $appointments]);
    }
}
