<?php

namespace App\Modules\Sus\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sus\Services\SusDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SusDashboardController extends Controller
{
    public function __invoke(Request $r, SusDashboardService $dashboard): View
    {
        abort_unless($r->user()->hasPermission('sus.dashboard'), 403);

        return view('pages.sus.dashboard', ['metrics' => $dashboard->metrics(session('current_unit_id'))]);
    }
}
