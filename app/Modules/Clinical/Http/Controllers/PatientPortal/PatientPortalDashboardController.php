<?php

namespace App\Modules\Clinical\Http\Controllers\PatientPortal;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Services\PatientPortalDashboardService;
use Illuminate\View\View;

class PatientPortalDashboardController extends Controller
{
    public function __invoke(PatientPortalDashboardService $dashboard): View
    {
        return view('patient-portal.dashboard', ['data' => $dashboard->forAccount(auth('patient')->user())]);
    }
}
