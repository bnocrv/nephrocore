<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Services\DashboardOverviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardOverviewService $dashboardOverviewService): View
    {
        return view('pages.dashboard.index', $dashboardOverviewService->overviewFor($request->user()));
    }
}
