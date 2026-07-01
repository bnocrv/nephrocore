<?php

namespace App\Modules\NursingSAE\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingSAE\Http\Requests\SaveNursingHistoryRequest;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\Services\NursingHistoryService;
use App\Policies\NursingSAEPolicy;

class NursingHistoryController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy) {}

    public function update(SaveNursingHistoryRequest $request, NursingSAERecord $record, NursingHistoryService $service)
    {
        abort_unless($this->policy->update($request->user(), $record), 403);
        $history = $service->save($record, $request->validated(), $request->user());

        return $request->wantsJson() ? response()->json($history) : back()->with('success', 'Histórico registrado.');
    }
}
