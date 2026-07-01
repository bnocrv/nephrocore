<?php

namespace App\Modules\NursingSAE\NANDA\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingSAE\Models\NursingDiagnosis;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NANDA\Http\Requests\LinkNandaDiagnosisRequest;
use App\Modules\NursingSAE\NANDA\Http\Requests\StoreNandaDiagnosisRequest;
use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use App\Modules\NursingSAE\NANDA\Services\NandaDiagnosisLinkService;
use App\Policies\NursingSAEPolicy;

class NandaDiagnosisLinkController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy) {}

    public function store(StoreNandaDiagnosisRequest $request, NursingSAERecord $record, NandaDiagnosisLinkService $service)
    {
        abort_unless($this->policy->confirmNandaSuggestion($request->user(), $record), 403);
        $nanda = NandaDiagnosis::query()->findOrFail($request->validated('nanda_diagnosis_id'));
        $diagnosis = $record->diagnoses()->create(['nanda_diagnosis_id' => $nanda->id, 'diagnosis_code' => $nanda->code, 'nanda_code' => $nanda->code, 'nanda_title' => $nanda->title, 'diagnostic_type' => $nanda->diagnostic_type, 'title' => $nanda->title, 'description' => $nanda->definition, 'priority' => $request->validated('priority', 'medium'), 'status' => 'active']);
        $service->link($diagnosis, $nanda, $request->validated('selected_indicators', []), $request->user(), $request->validated('confidence_score'));

        return response()->json($diagnosis->refresh(), 201);
    }

    public function link(LinkNandaDiagnosisRequest $request, NursingDiagnosis $diagnosis, NandaDiagnosisLinkService $service)
    {
        $diagnosis->load('record');
        abort_unless($this->policy->linkNandaDiagnosis($request->user(), $diagnosis->record), 403);
        $nanda = NandaDiagnosis::query()->findOrFail($request->validated('nanda_diagnosis_id'));

        return response()->json($service->link($diagnosis, $nanda, $request->validated('selected_indicators', []), $request->user(), $request->validated('confidence_score')));
    }

    public function destroy(NursingDiagnosis $diagnosis, NandaDiagnosisLinkService $service)
    {
        $diagnosis->load('record');
        abort_unless($this->policy->linkNandaDiagnosis(request()->user(), $diagnosis->record), 403);

        return response()->json($service->unlink($diagnosis, request()->user()));
    }
}
