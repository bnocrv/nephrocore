<?php

namespace App\Modules\NursingSAE\NIC\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingSAE\Models\NursingPrescription;
use App\Modules\NursingSAE\NIC\Http\Requests\LinkNicPrescriptionRequest;
use App\Modules\NursingSAE\NIC\Models\NicIntervention;
use App\Modules\NursingSAE\NIC\Services\NicPrescriptionService;
use App\Policies\NursingSAEPolicy;

class NicPrescriptionLinkController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy) {}

    public function link(LinkNicPrescriptionRequest $request, NursingPrescription $prescription, NicPrescriptionService $service)
    {
        $prescription->load('record');
        abort_unless($this->policy->linkNicPrescription($request->user(), $prescription->record), 403);
        $intervention = NicIntervention::query()->findOrFail($request->validated('nic_intervention_id'));

        return response()->json($service->link($prescription, $intervention, $request->validated('selected_activities', []), $request->validated(), $request->user()));
    }

    public function destroy(NursingPrescription $prescription, NicPrescriptionService $service)
    {
        $prescription->load('record', 'nicLink');
        abort_unless($this->policy->linkNicPrescription(request()->user(), $prescription->record), 403);

        return response()->json($service->unlink($prescription, request()->user()));
    }
}
