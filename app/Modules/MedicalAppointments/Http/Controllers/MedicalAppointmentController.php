<?php

namespace App\Modules\MedicalAppointments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentPriority;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentType;
use App\Modules\MedicalAppointments\Http\Requests\StoreMedicalAppointmentRequest;
use App\Modules\MedicalAppointments\Http\Requests\UpdateMedicalAppointmentRequest;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentRescheduleService;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentSearchService;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentService;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicalAppointmentController extends Controller
{
    public function index(Request $request, MedicalAppointmentSearchService $search): View
    {
        return view('pages.clinical.appointments.index', ['appointments' => $search->appointments($request->all()), 'statuses' => MedicalAppointmentStatus::cases(), 'professionals' => User::query()->orderBy('first_name')->orderBy('last_name')->get()]);
    }

    public function create(): View
    {
        return view('pages.clinical.appointments.create', $this->form(new MedicalAppointment));
    }

    public function store(StoreMedicalAppointmentRequest $request, MedicalAppointmentService $service): RedirectResponse
    {
        $patient = Patient::query()->findOrFail($request->validated('patient_id'));
        $appointment = $service->create($patient, $request->validated() + ['unit_id' => $request->validated('unit_id') ?: session('current_unit_id')], $request->user());

        return redirect()->route('clinical.appointments.show', $appointment)->with('success', 'Consulta agendada.');
    }

    public function show(MedicalAppointment $appointment): View
    {
        return view('pages.clinical.appointments.show', ['appointment' => $appointment->load(['patient', 'professional', 'episode', 'medicalRecord', 'reschedules'])]);
    }

    public function edit(MedicalAppointment $appointment): View
    {
        return view('pages.clinical.appointments.edit', $this->form($appointment));
    }

    public function update(UpdateMedicalAppointmentRequest $request, MedicalAppointment $appointment, MedicalAppointmentService $service): RedirectResponse
    {
        $service->update($appointment, $request->validated(), $request->user());

        return redirect()->route('clinical.appointments.show', $appointment)->with('success', 'Consulta atualizada.');
    }

    public function confirm(Request $request, MedicalAppointment $appointment, MedicalAppointmentStatusService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('medical_appointments.confirm'), 403);
        $service->confirm($appointment, $request->user());

        return back()->with('success', 'Consulta confirmada.');
    }

    public function checkIn(Request $request, MedicalAppointment $appointment, MedicalAppointmentStatusService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('medical_appointments.check_in'), 403);
        $service->checkIn($appointment, $request->user());

        return back()->with('success', 'Check-in realizado.');
    }

    public function start(Request $request, MedicalAppointment $appointment, MedicalAppointmentStatusService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('medical_appointments.start'), 403);
        $service->start($appointment, $request->user());

        return back()->with('success', 'Atendimento iniciado.');
    }

    public function finish(Request $request, MedicalAppointment $appointment, MedicalAppointmentStatusService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('medical_appointments.finish'), 403);
        $data = $request->validate(['notes' => ['nullable', 'string']]);
        $service->finish($appointment, $request->user(), $data['notes'] ?? null);

        return back()->with('success', 'Atendimento concluído.');
    }

    public function cancel(Request $request, MedicalAppointment $appointment, MedicalAppointmentStatusService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('medical_appointments.cancel'), 403);
        $data = $request->validate(['cancellation_reason' => ['required', 'string', 'max:255']]);
        $service->cancel($appointment, $data['cancellation_reason'], $request->user());

        return back()->with('warning', 'Consulta cancelada.');
    }

    public function noShow(Request $request, MedicalAppointment $appointment, MedicalAppointmentStatusService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('medical_appointments.no_show'), 403);
        $service->noShow($appointment, $request->user());

        return back()->with('warning', 'Falta registrada.');
    }

    public function reschedule(StoreMedicalAppointmentRequest $request, MedicalAppointment $appointment, MedicalAppointmentRescheduleService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('medical_appointments.reschedule'), 403);
        $new = $service->reschedule($appointment, $request->validated(), $request->user());

        return redirect()->route('clinical.appointments.show', $new)->with('success', 'Consulta reagendada.');
    }

    private function form(MedicalAppointment $appointment): array
    {
        return ['appointment' => $appointment, 'patients' => Patient::query()->forCurrentUnit()->active()->orderBy('full_name')->limit(200)->get(), 'professionals' => User::query()->active()->orderBy('first_name')->orderBy('last_name')->get(), 'types' => MedicalAppointmentType::cases(), 'priorities' => MedicalAppointmentPriority::cases()];
    }
}
