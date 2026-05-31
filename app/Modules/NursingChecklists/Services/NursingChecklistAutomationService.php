<?php

namespace App\Modules\NursingChecklists\Services;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingChecklists\Enums\NursingChecklistContextType;
use App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus;
use App\Modules\NursingChecklists\Enums\NursingChecklistType;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplate;
use Illuminate\Validation\ValidationException;

class NursingChecklistAutomationService
{
    public function __construct(
        private readonly NursingChecklistRunService $runs,
        private readonly NursingChecklistValidationService $validation,
    ) {}

    public function templatesForSession(HemodialysisSession $session): array
    {
        return NursingChecklistTemplate::query()
            ->active()
            ->where('context_type', NursingChecklistContextType::HemodialysisSession->value)
            ->where(fn ($query) => $query->whereNull('unit_id')->orWhere('unit_id', $session->unit_id))
            ->with('items')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->all();
    }

    public function startForSession(HemodialysisSession $session, NursingChecklistTemplate $template, User $actor): NursingChecklistRun
    {
        return $this->runs->start($template, [
            'unit_id' => $session->unit_id,
            'patient_id' => $session->patient_id,
            'hemodialysis_session_id' => $session->id,
            'machine_id' => $session->machine_id,
            'station_id' => $session->station_id,
        ], $actor);
    }

    public function requireCompletedForStart(HemodialysisSession $session): void
    {
        $this->requireCompletedType($session, NursingChecklistType::PreDialysis->value, 'Checklist pré-HD obrigatório pendente.');
    }

    public function requireCompletedForEnd(HemodialysisSession $session): void
    {
        $this->requireCompletedType($session, NursingChecklistType::PostDialysis->value, 'Checklist pós-HD obrigatório pendente.');
    }

    public function sessionStatus(HemodialysisSession $session): array
    {
        $runs = NursingChecklistRun::query()
            ->with(['template', 'runItems.templateItem'])
            ->where('hemodialysis_session_id', $session->id)
            ->get();

        return [
            'pending' => $runs->whereIn('status', [NursingChecklistRunStatus::Pending->value, NursingChecklistRunStatus::InProgress->value])->count(),
            'blocked' => $runs->where('status', NursingChecklistRunStatus::Blocked->value)->count(),
            'completed' => $runs->where('status', NursingChecklistRunStatus::Completed->value)->count(),
            'critical_failures' => $runs->sum(fn (NursingChecklistRun $run): int => $run->critical_failures_count),
            'runs' => $runs,
        ];
    }

    private function requireCompletedType(HemodialysisSession $session, string $type, string $message): void
    {
        $templateExists = NursingChecklistTemplate::query()
            ->active()
            ->where('context_type', NursingChecklistContextType::HemodialysisSession->value)
            ->where('checklist_type', $type)
            ->where(fn ($query) => $query->whereNull('unit_id')->orWhere('unit_id', $session->unit_id))
            ->where(fn ($query) => $query->where('metadata->required_for_session_flow', true)->orWhere('requires_signature', true))
            ->exists();

        if (! $templateExists) {
            return;
        }

        $completed = NursingChecklistRun::query()
            ->where('hemodialysis_session_id', $session->id)
            ->whereHas('template', fn ($query) => $query->where('checklist_type', $type))
            ->where('status', NursingChecklistRunStatus::Completed->value)
            ->exists();

        if (! $completed) {
            throw ValidationException::withMessages(['checklists' => $message]);
        }
    }
}
