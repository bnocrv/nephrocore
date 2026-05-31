<?php

namespace App\Modules\ClinicalProtocols\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Patient;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolExecutionStatus;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocol;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocolExecution;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocolTask;
use App\Modules\ClinicalProtocols\Services\ClinicalProtocolApprovalService;
use App\Modules\ClinicalProtocols\Services\ClinicalProtocolDashboardService;
use App\Modules\ClinicalProtocols\Services\ClinicalProtocolEngineService;
use App\Policies\ClinicalProtocolPolicy;
use Illuminate\Http\Request;

class ClinicalProtocolController extends Controller
{
    public function __construct(private readonly ClinicalProtocolPolicy $policy) {}

    public function index(Request $request)
    {
        abort_unless($this->policy->viewAny($request->user()), 403);

        $protocols = ClinicalProtocol::query()
            ->withCount(['rules', 'executions'])
            ->when($request->string('category')->toString(), fn ($query, string $category) => $query->where('category', $category))
            ->orderBy('category')
            ->orderBy('name')
            ->paginate(20);

        return $request->wantsJson() ? response()->json($protocols) : view('pages.clinical-protocols.index', compact('protocols'));
    }

    public function dashboard(Request $request, ClinicalProtocolDashboardService $service)
    {
        abort_unless($this->policy->viewAny($request->user()), 403);

        $metrics = $service->metrics();
        $recentExecutions = ClinicalProtocolExecution::query()->with(['protocol', 'patient', 'approvedBy'])->latest('triggered_at')->limit(8)->get();
        $openTasks = ClinicalProtocolTask::query()->with(['execution.protocol', 'execution.patient', 'assignedTo'])->latest()->limit(8)->get();

        return $request->wantsJson()
            ? response()->json(compact('metrics', 'recentExecutions', 'openTasks'))
            : view('pages.clinical-protocols.dashboard', compact('metrics', 'recentExecutions', 'openTasks'));
    }

    public function recommendations(Request $request)
    {
        abort_unless($this->policy->viewAny($request->user()), 403);

        $executions = ClinicalProtocolExecution::query()
            ->with(['protocol', 'patient', 'session', 'tasks'])
            ->where('status', ClinicalProtocolExecutionStatus::PendingApproval->value)
            ->latest('triggered_at')
            ->paginate(20);

        return $request->wantsJson() ? response()->json($executions) : view('pages.clinical-protocols.recommendations', compact('executions'));
    }

    public function executions(Request $request)
    {
        abort_unless($this->policy->viewAny($request->user()), 403);

        $executions = ClinicalProtocolExecution::query()
            ->with(['protocol', 'patient', 'session', 'approvedBy'])
            ->latest('triggered_at')
            ->paginate(25);

        return $request->wantsJson() ? response()->json($executions) : view('pages.clinical-protocols.executions', compact('executions'));
    }

    public function evaluate(Request $request, ClinicalProtocol $protocol, ClinicalProtocolEngineService $engine)
    {
        abort_unless($this->policy->execute($request->user(), $protocol), 403);

        $data = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
        ]);

        $patient = Patient::query()->findOrFail($data['patient_id']);
        $execution = $engine->runProtocol($protocol, $patient);

        if ($request->wantsJson()) {
            return response()->json(['triggered' => (bool) $execution, 'execution' => $execution]);
        }

        return back()->with('status', $execution ? 'Protocolo disparado e aguardando aprovação.' : 'Protocolo avaliado sem disparo.');
    }

    public function approve(Request $request, ClinicalProtocolExecution $execution, ClinicalProtocolApprovalService $approval)
    {
        abort_unless($this->policy->approve($request->user(), $execution), 403);

        $data = $request->validate(['justification' => ['nullable', 'string', 'max:2000']]);
        $approval->approve($execution, $request->user(), $data['justification'] ?? null);

        return $request->wantsJson() ? response()->json($execution->refresh()) : back()->with('status', 'Recomendação aprovada. Nenhuma prescrição foi alterada automaticamente.');
    }

    public function reject(Request $request, ClinicalProtocolExecution $execution, ClinicalProtocolApprovalService $approval)
    {
        abort_unless($this->policy->approve($request->user(), $execution), 403);

        $data = $request->validate(['justification' => ['required', 'string', 'max:2000']]);
        $approval->reject($execution, $request->user(), $data['justification']);

        return $request->wantsJson() ? response()->json($execution->refresh()) : back()->with('status', 'Recomendação rejeitada com justificativa.');
    }
}
