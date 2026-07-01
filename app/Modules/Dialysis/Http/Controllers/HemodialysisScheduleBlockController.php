<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\HemodialysisScheduleBlock;
use App\Modules\Dialysis\Models\HemodialysisShift;
use App\Modules\Dialysis\Services\HemodialysisScheduleBlockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HemodialysisScheduleBlockController extends Controller
{
    public function index(): View
    {
        return view('pages.dialysis.schedule-blocks.index', ['blocks' => HemodialysisScheduleBlock::query()->with(['room', 'station', 'machine', 'shift'])->forCurrentUnit()->latest()->get(), 'rooms' => DialysisRoom::query()->with('stations.machine')->forCurrentUnit()->get(), 'shifts' => HemodialysisShift::query()->forCurrentUnit()->get()]);
    }

    public function store(Request $r, HemodialysisScheduleBlockService $s): RedirectResponse
    {
        $s->save($this->data($r), $r->user(), null, $r);

        return back();
    }

    public function update(Request $r, HemodialysisScheduleBlock $block, HemodialysisScheduleBlockService $s): RedirectResponse
    {
        $s->save($this->data($r), $r->user(), $block, $r);

        return back();
    }

    private function data(Request $r): array
    {
        return $r->validate(['block_type' => 'required|string', 'title' => 'required|string|max:160', 'reason' => 'nullable|string', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'room_id' => 'nullable|exists:dialysis_rooms,id', 'station_id' => 'nullable|exists:dialysis_stations,id', 'machine_id' => 'nullable|exists:dialysis_machines,id', 'shift_id' => 'nullable|exists:hemodialysis_shifts,id', 'active' => 'nullable|boolean']);
    }
}
