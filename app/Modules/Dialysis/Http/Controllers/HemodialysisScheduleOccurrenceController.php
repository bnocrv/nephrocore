<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;
use App\Modules\Dialysis\Services\HemodialysisScheduleGenerationService;
use App\Modules\Dialysis\Services\HemodialysisScheduleOccurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HemodialysisScheduleOccurrenceController extends Controller
{
    public function store(Request $r, HemodialysisScheduleOccurrenceService $s): RedirectResponse
    {
        $data = $r->validate(['patient_id' => 'required|exists:patients,id', 'occurrence_date' => 'required|date', 'shift_id' => 'required|exists:hemodialysis_shifts,id', 'room_id' => 'required|exists:dialysis_rooms,id', 'station_id' => 'required|exists:dialysis_stations,id', 'machine_id' => 'nullable|exists:dialysis_machines,id', 'occurrence_type' => 'required|string', 'notes' => 'nullable|string']);
        $s->create($data + ['unit_id' => (int) session('current_unit_id')], $r->user(), $r);

        return back()->with('success', 'Encaixe incluído.');
    }

    public function confirm(Request $r, HemodialysisScheduleOccurrence $occurrence, HemodialysisScheduleOccurrenceService $s): RedirectResponse
    {
        $s->confirm($occurrence, $r->user(), $r);

        return back()->with('success', 'Ocorrência confirmada.');
    }

    public function generateSession(Request $r, HemodialysisScheduleOccurrence $occurrence, HemodialysisScheduleGenerationService $s): RedirectResponse
    {
        $session = $s->session($occurrence, $r->user(), $r);

        return redirect()->route('dialysis.sessions.show', $session)->with('success', 'Sessão HD gerada pela agenda.');
    }

    public function cancel(Request $r, HemodialysisScheduleOccurrence $occurrence, HemodialysisScheduleOccurrenceService $s): RedirectResponse
    {
        $s->cancel($occurrence, $r->validate(['cancellation_reason' => 'required|string|max:2000'])['cancellation_reason'], $r->user(), $r);

        return back()->with('success', 'Ocorrência cancelada.');
    }

    public function reschedule(Request $r, HemodialysisScheduleOccurrence $occurrence, HemodialysisScheduleOccurrenceService $s): RedirectResponse
    {
        $s->reschedule($occurrence, $r->validate(['occurrence_date' => 'required|date', 'shift_id' => 'required|exists:hemodialysis_shifts,id', 'room_id' => 'required|exists:dialysis_rooms,id', 'station_id' => 'required|exists:dialysis_stations,id', 'machine_id' => 'nullable|exists:dialysis_machines,id']), $r->user(), $r);

        return back()->with('success', 'Ocorrência reagendada.');
    }
}
