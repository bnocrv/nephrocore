<?php

namespace App\Modules\NursingSAE\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingSAE\Http\Requests\StoreNursingCarePlanRequest;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\Services\NursingCarePlanService;
use App\Policies\NursingSAEPolicy;

class NursingCarePlanController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy) {}

    public function store(StoreNursingCarePlanRequest $request, NursingSAERecord $record, NursingCarePlanService $service)
    {
        abort_unless($this->policy->update($request->user(), $record), 403);
        $plan = $service->create($record, $request->validated(), $request->user());

        return $request->wantsJson() ? response()->json($plan, 201) : back()->with('success', 'Plano de cuidado criado.');
    }
}
