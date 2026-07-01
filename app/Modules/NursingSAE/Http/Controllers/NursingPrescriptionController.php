<?php

namespace App\Modules\NursingSAE\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingSAE\Http\Requests\CheckNursingInterventionRequest;
use App\Modules\NursingSAE\Http\Requests\StoreNursingPrescriptionRequest;
use App\Modules\NursingSAE\Models\NursingPrescription;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\Services\NursingPrescriptionService;
use App\Policies\NursingSAEPolicy;

class NursingPrescriptionController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy) {}

    public function store(StoreNursingPrescriptionRequest $request, NursingSAERecord $record, NursingPrescriptionService $service)
    {
        abort_unless($this->policy->update($request->user(), $record), 403);
        $p = $service->create($record, $request->validated(), $request->user());

        return $request->wantsJson() ? response()->json($p, 201) : back()->with('success', 'Prescrição de enfermagem criada.');
    }

    public function check(CheckNursingInterventionRequest $request, NursingPrescription $prescription, NursingPrescriptionService $service)
    {
        $prescription->load('record');
        abort_unless($this->policy->check($request->user(), $prescription->record), 403);
        $check = $service->check($prescription, $request->validated(), $request->user());

        return $request->wantsJson() ? response()->json($check, 201) : back()->with('success', 'Intervenção checada.');
    }
}
