<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Services\HemodialysisScheduleBoardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HemodialysisScheduleBoardController extends Controller
{
    public function __invoke(Request $r, HemodialysisScheduleBoardService $service): View
    {
        return view('pages.dialysis.schedule.board', ['board' => $service->board($r->string('date')->toString() ?: today()->toDateString())]);
    }
}
