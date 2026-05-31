<?php

namespace App\Modules\Compliance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Compliance\Services\ComplianceDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplianceDashboardController extends Controller
{
    public function __invoke(Request $request, ComplianceDashboardService $dashboardService, AuditLogger $auditLogger): View
    {
        abort_unless($request->user()?->hasPermission('compliance.dashboard.view'), 403);

        $auditLogger->success('compliance.dashboard_viewed', $request->user(), [], $request);

        return view('pages.compliance.index', $dashboardService->dashboard());
    }
}
