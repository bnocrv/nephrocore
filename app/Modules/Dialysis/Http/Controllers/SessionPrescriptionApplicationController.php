<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Http\Requests\ApplySessionPrescriptionRequest;
use App\Modules\Dialysis\Http\Requests\OverrideSessionPrescriptionRequest;
use App\Modules\Dialysis\Models\DialysisPrescription;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Services\SessionPrescriptionApplicationService;
use Illuminate\Http\RedirectResponse;

class SessionPrescriptionApplicationController extends Controller
{
    public function apply(ApplySessionPrescriptionRequest $request, HemodialysisSession $session, SessionPrescriptionApplicationService $service): RedirectResponse
    {
        $prescription = $request->validated('dialysis_prescription_id') ? DialysisPrescription::query()->findOrFail($request->validated('dialysis_prescription_id')) : null;
        $service->apply($session, $prescription, $request->user(), $request);

        return back()->with('success', 'Prescrição dialítica aplicada à sessão.');
    }

    public function override(OverrideSessionPrescriptionRequest $request, HemodialysisSession $session, SessionPrescriptionApplicationService $service): RedirectResponse
    {
        $data = $request->validated();
        $prescription = DialysisPrescription::query()->findOrFail($data['dialysis_prescription_id']);
        $service->override($session, $prescription, $data['override_data'], $data['override_reason'], $request->user(), $request);

        return back()->with('warning', 'Override registrado com justificativa.');
    }
}
