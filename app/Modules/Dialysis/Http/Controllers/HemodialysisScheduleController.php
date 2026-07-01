<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Services\HemodialysisScheduleBoardService;
use App\Modules\Dialysis\Services\HemodialysisScheduleGenerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HemodialysisScheduleController extends Controller
{
    public function index(Request $r, HemodialysisScheduleBoardService $board): View
    {
        return view('pages.dialysis.schedule.index', ['board' => $board->board($r->string('date')->toString() ?: today()->toDateString())]);
    }

    public function generate(Request $r, HemodialysisScheduleGenerationService $service): RedirectResponse
    {
        $data = $r->validate(['from' => 'required|date', 'until' => 'required|date|after_or_equal:from']);
        $count = $service->generate($data['from'], $data['until'], $r->user(), $r);

        return back()->with('success', "$count ocorrências geradas.");
    }
}
