<?php

namespace App\Modules\Consumptions\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Consumptions\Services\PatientConsumptionDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientConsumptionDashboardController extends Controller
{
    public function __invoke(Request $request, PatientConsumptionDashboardService $dashboard): View
    {
        abort_unless($request->user()->hasPermission('patient_consumptions.dashboard'), 403);

        return view('pages.consumptions.dashboard', ['metrics' => $dashboard->metrics(session('current_unit_id'))]);
    }
}
