<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Services\HemodialysisScheduleCapacityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HemodialysisScheduleCapacityController extends Controller
{
    public function __invoke(Request $r, HemodialysisScheduleCapacityService $service): View
    {
        $date = $r->string('date')->toString() ?: today()->toDateString();

        return view('pages.dialysis.schedule.capacity', ['date' => $date, 'capacity' => $service->summary($date)]);
    }
}
