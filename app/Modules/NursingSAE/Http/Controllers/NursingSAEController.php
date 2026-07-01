<?php

namespace App\Modules\NursingSAE\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingSAE\Http\Requests\CloseNursingSAERequest;
use App\Modules\NursingSAE\Http\Requests\OpenNursingSAERequest;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\Services\NursingSAEService;
use App\Policies\NursingSAEPolicy;
use Illuminate\Http\Request;

class NursingSAEController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy) {}

    public function index(Request $request)
    {
        abort_unless($this->policy->viewAny($request->user()), 403);
        $records = NursingSAERecord::query()->with(['patient', 'session', 'openedBy', 'latestEvolution'])->forCurrentUnit()->latest('opened_at')->paginate(20);

        return $request->wantsJson() ? response()->json($records) : view('pages.nursing-sae.index', compact('records'));
    }

    public function show(Request $request, NursingSAERecord $record)
    {
        abort_unless($this->policy->view($request->user(), $record), 403);
        $record->load(['patient', 'session', 'history', 'diagnoses.carePlans', 'carePlans.prescriptions.latestCheck', 'prescriptions.checks.checkedBy', 'evolutions.recordedBy', 'riskAssessments.assessedBy', 'openedBy', 'closedBy']);

        return $request->wantsJson() ? response()->json($record) : view('pages.nursing-sae.show', compact('record'));
    }

    public function store(OpenNursingSAERequest $request, NursingSAEService $service)
    {
        abort_unless($this->policy->create($request->user()), 403);
        $patient = Patient::query()->findOrFail($request->validated('patient_id'));
        $session = $request->validated('session_id') ? HemodialysisSession::query()->findOrFail($request->validated('session_id')) : null;
        $record = $service->open($patient, $session, $request->user(), $request->validated());

        return $request->wantsJson() ? response()->json($record, 201) : redirect()->route('nursing-sae.show', $record)->with('success', 'SAE aberta.');
    }

    public function close(CloseNursingSAERequest $request, NursingSAERecord $record, NursingSAEService $service)
    {
        abort_unless($this->policy->close($request->user(), $record), 403);
        $service->close($record, $request->user());

        return $request->wantsJson() ? response()->json($record->refresh()) : back()->with('success', 'SAE fechada.');
    }
}
