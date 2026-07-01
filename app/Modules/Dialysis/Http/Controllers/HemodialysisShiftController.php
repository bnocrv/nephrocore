<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Models\HemodialysisShift;
use App\Modules\Dialysis\Services\HemodialysisShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HemodialysisShiftController extends Controller
{
    public function index(): View
    {
        return view('pages.dialysis.shifts.index', ['shifts' => HemodialysisShift::query()->forCurrentUnit()->orderBy('sort_order')->get()]);
    }

    public function create(): View
    {
        $this->authorize('manage', HemodialysisShift::class);

        return view('pages.dialysis.shifts.form', ['shift' => new HemodialysisShift]);
    }

    public function edit(HemodialysisShift $shift): View
    {
        $this->authorize('manage', $shift);

        return view('pages.dialysis.shifts.form', compact('shift'));
    }

    public function store(Request $r, HemodialysisShiftService $s): RedirectResponse
    {
        $this->authorize('manage', HemodialysisShift::class);
        $s->save($this->data($r), $r->user(), null, $r);

        return redirect()->route('dialysis.shifts.index');
    }

    public function update(Request $r, HemodialysisShift $shift, HemodialysisShiftService $s): RedirectResponse
    {
        $this->authorize('manage', $shift);
        $s->save($this->data($r), $r->user(), $shift, $r);

        return redirect()->route('dialysis.shifts.index');
    }

    private function data(Request $r): array
    {
        return $r->validate(['name' => 'required|string|max:120', 'code' => 'required|string|max:40', 'starts_at' => 'required', 'ends_at' => 'required', 'active' => 'nullable|boolean', 'sort_order' => 'nullable|integer']);
    }
}
