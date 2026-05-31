<?php

namespace App\Modules\Analytics\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Services\AnalyticsDashboardService;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsDashboardController extends Controller
{
    public function __invoke(Request $request, AnalyticsDashboardService $dashboard, AuditLogger $audit): View
    {
        abort_unless($request->user()?->hasPermission('analytics.view'), 403);
        $audit->info('analytics.dashboard_viewed', null, ['unit_id' => session('current_unit_id')], $request);

        return view('pages.analytics.index', $dashboard->dashboard());
    }
}
