<?php

namespace App\Modules\MedicalAppointments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\MedicalAppointments\Http\Requests\StoreMedicalAppointmentScheduleRequest;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentSchedule;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentScheduleService;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MedicalAppointmentScheduleController extends Controller
{
    public function index(MedicalAppointmentSearchService $search): View
    {
        return view('pages.clinical.appointment-schedules.index', ['schedules' => $search->schedules(), 'professionals' => User::query()->active()->orderBy('first_name')->orderBy('last_name')->get()]);
    }

    public function store(StoreMedicalAppointmentScheduleRequest $request, MedicalAppointmentScheduleService $service): RedirectResponse
    {
        $service->create($request->validated() + ['unit_id' => $request->validated('unit_id') ?: session('current_unit_id')], $request->user());

        return back()->with('success', 'Agenda profissional criada.');
    }

    public function update(StoreMedicalAppointmentScheduleRequest $request, MedicalAppointmentSchedule $schedule, MedicalAppointmentScheduleService $service): RedirectResponse
    {
        $service->update($schedule, $request->validated(), $request->user());

        return back()->with('success', 'Agenda atualizada.');
    }
}
