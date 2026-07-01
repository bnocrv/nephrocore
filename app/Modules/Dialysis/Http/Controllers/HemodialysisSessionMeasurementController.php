<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Http\Requests\StoreHemodialysisMeasurementRequest;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Services\HemodialysisSessionMeasurementService;
use Illuminate\Http\RedirectResponse;

class HemodialysisSessionMeasurementController extends Controller
{
    public function store(StoreHemodialysisMeasurementRequest $request, HemodialysisSession $session, HemodialysisSessionMeasurementService $service): RedirectResponse
    {
        $service->create($session, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Medição registrada.');
    }
}
