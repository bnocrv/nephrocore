<?php

namespace App\Modules\NursingSAE\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingSAE\Http\Requests\StoreNursingRiskAssessmentRequest;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\Services\NursingRiskAssessmentService;
use App\Policies\NursingSAEPolicy;

class NursingRiskAssessmentController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy) {}

    public function store(StoreNursingRiskAssessmentRequest $request, NursingSAERecord $record, NursingRiskAssessmentService $service)
    {
        abort_unless($this->policy->update($request->user(), $record), 403);
        $risk = $service->create($record, $request->validated(), $request->user());

        return $request->wantsJson() ? response()->json($risk, 201) : back()->with('success', 'Risco avaliado.');
    }
}
