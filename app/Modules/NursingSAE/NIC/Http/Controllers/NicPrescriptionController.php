<?php

namespace App\Modules\NursingSAE\NIC\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NIC\Http\Requests\StoreNicPrescriptionRequest;
use App\Modules\NursingSAE\NIC\Models\NicIntervention;
use App\Modules\NursingSAE\NIC\Services\NicPrescriptionService;
use App\Policies\NursingSAEPolicy;

class NicPrescriptionController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy) {}

    public function store(StoreNicPrescriptionRequest $request, NursingSAERecord $record, NicPrescriptionService $service)
    {
        abort_unless($this->policy->createNicPrescription($request->user(), $record), 403);
        $intervention = NicIntervention::query()->findOrFail($request->validated('nic_intervention_id'));
        $prescription = $service->createFromNic($record, $intervention, $request->validated(), $request->user());

        return response()->json($prescription, 201);
    }
}
