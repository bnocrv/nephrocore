<?php

namespace App\Modules\NursingSAE\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingSAE\Http\Requests\StoreNursingEvolutionRequest;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\Services\NursingEvolutionService;
use App\Policies\NursingSAEPolicy;

class NursingEvolutionController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy) {}

    public function store(StoreNursingEvolutionRequest $request, NursingSAERecord $record, NursingEvolutionService $service)
    {
        abort_unless($this->policy->update($request->user(), $record), 403);
        $e = $service->create($record, $request->validated(), $request->user());

        return $request->wantsJson() ? response()->json($e, 201) : back()->with('success', 'Evolução registrada.');
    }
}
