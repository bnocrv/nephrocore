<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Services\DialysisMachineMaintenanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DialysisMachineMaintenanceController extends Controller
{
    public function __invoke(Request $request, DialysisMachineMaintenanceService $maintenance): View
    {
        abort_unless($request->user()?->hasPermission('dialysis_machine_maintenance.view'), 403);

        return view('pages.dialysis.machines.maintenance', ['summary' => $maintenance->summary(), 'data' => $maintenance->upcoming()]);
    }
}
