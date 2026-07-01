<?php

namespace App\Modules\NursingSAE\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingSAE\Http\Requests\StoreNursingDiagnosisRequest;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\Services\NursingDiagnosisService;
use App\Policies\NursingSAEPolicy;

class NursingDiagnosisController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy) {}

    public function store(StoreNursingDiagnosisRequest $request, NursingSAERecord $record, NursingDiagnosisService $service)
    {
        abort_unless($this->policy->update($request->user(), $record), 403);
        $diagnosis = $service->create($record, $request->validated(), $request->user());

        return $request->wantsJson() ? response()->json($diagnosis, 201) : back()->with('success', 'Diagnóstico criado.');
    }
}
