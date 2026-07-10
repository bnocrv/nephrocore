<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\HemodialysisScheduleRecurrenceType;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\HemodialysisScheduleTemplate;
use App\Modules\Dialysis\Models\HemodialysisShift;
use App\Modules\Dialysis\Services\HemodialysisScheduleTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HemodialysisScheduleTemplateController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', HemodialysisScheduleTemplate::class);

        return view('pages.dialysis.schedule-templates.index', ['templates' => HemodialysisScheduleTemplate::query()->with(['patient', 'slots.shift', 'slots.station'])->forCurrentUnit()->latest()->paginate(20)]);
    }

    public function create(): View
    {
        $this->authorize('create', HemodialysisScheduleTemplate::class);

        return view('pages.dialysis.schedule-templates.form', $this->form(new HemodialysisScheduleTemplate));
    }

    public function show(HemodialysisScheduleTemplate $template): View
    {
        $this->authorize('view', $template);

        return view('pages.dialysis.schedule-templates.show', ['template' => $template->load(['patient', 'slots.shift', 'slots.station', 'occurrences'])]);
    }

    public function edit(HemodialysisScheduleTemplate $template): View
    {
        $this->authorize('update', $template);

        return view('pages.dialysis.schedule-templates.form', $this->form($template));
    }

    public function store(Request $r, HemodialysisScheduleTemplateService $s): RedirectResponse
    {
        $this->authorize('create', HemodialysisScheduleTemplate::class);
        $t = $s->create($this->data($r), $r->user(), $r);

        return redirect()->route('dialysis.schedule-templates.show', $t);
    }

    public function update(Request $r, HemodialysisScheduleTemplate $template, HemodialysisScheduleTemplateService $s): RedirectResponse
    {
        $this->authorize('update', $template);
        $s->update($template, $this->data($r), $r->user(), $r);

        return redirect()->route('dialysis.schedule-templates.show', $template)->with('success', 'Escala atualizada.');
    }

    private function data(Request $r): array
    {
        $d = $r->validate(['patient_id' => 'required|exists:patients,id', 'recurrence_type' => 'required|string', 'weekdays' => 'required|array', 'weekdays.*' => 'integer|min:1|max:7', 'valid_from' => 'required|date', 'valid_until' => 'nullable|date|after_or_equal:valid_from', 'shift_id' => 'required|exists:hemodialysis_shifts,id', 'room_id' => 'required|exists:dialysis_rooms,id', 'station_id' => 'required|exists:dialysis_stations,id', 'machine_id' => 'nullable|exists:dialysis_machines,id', 'notes' => 'nullable|string']);
        $shift = HemodialysisShift::findOrFail($d['shift_id']);
        $d['slots'] = collect($d['weekdays'])->map(fn ($day) => ['weekday' => $day, 'shift_id' => $d['shift_id'], 'room_id' => $d['room_id'], 'station_id' => $d['station_id'], 'machine_id' => $d['machine_id'] ?? null, 'starts_at' => $shift->starts_at, 'ends_at' => $shift->ends_at])->all();

        return $d;
    }

    private function form(HemodialysisScheduleTemplate $template): array
    {
        return compact('template') + ['patients' => Patient::query()->forCurrentUnit()->where('active', true)->orderBy('full_name')->get(), 'shifts' => HemodialysisShift::query()->forCurrentUnit()->where('active', true)->orderBy('sort_order')->get(), 'rooms' => DialysisRoom::query()->with('stations.machine')->forCurrentUnit()->where('active', true)->get(), 'recurrences' => HemodialysisScheduleRecurrenceType::cases()];
    }
}
