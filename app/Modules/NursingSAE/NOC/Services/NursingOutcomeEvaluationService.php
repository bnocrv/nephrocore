<?php

namespace App\Modules\NursingSAE\NOC\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\TimelineEventCategory;
use App\Modules\Clinical\Enums\TimelineEventSeverity;
use App\Modules\Clinical\Enums\TimelineEventType;
use App\Modules\Clinical\Enums\TimelineEventVisibility;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\NOC\Enums\NursingOutcomeProgressStatus;
use App\Modules\NursingSAE\NOC\Enums\NursingOutcomeStatus;
use App\Modules\NursingSAE\NOC\Models\NursingOutcomeIndicator;
use App\Modules\NursingSAE\NOC\Models\PatientNursingOutcome;
use App\Modules\NursingSAE\NOC\Models\PatientNursingOutcomeEvaluation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NursingOutcomeEvaluationService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NursingOutcomeProgressService $progress,
        private readonly PatientTimelineService $timeline,
    ) {}

    public function register(PatientNursingOutcome $patientOutcome, array $data, User $user): PatientNursingOutcomeEvaluation
    {
        $patientOutcome->loadMissing(['patient', 'outcome']);
        $indicator = $this->indicator($patientOutcome, $data['nursing_outcome_indicator_id'] ?? null);
        $score = (float) $data['score'];

        if ($indicator && ! $indicator->containsScore($score)) {
            throw ValidationException::withMessages([
                'score' => "O score deve estar entre {$indicator->scale_min} e {$indicator->scale_max} para o indicador selecionado.",
            ]);
        }

        return DB::transaction(function () use ($patientOutcome, $indicator, $score, $data, $user): PatientNursingOutcomeEvaluation {
            $previousScore = $patientOutcome->current_score !== null
                ? (float) $patientOutcome->current_score
                : $patientOutcome->evaluations()->latest('evaluated_at')->value('score');

            $progressStatus = $this->progress->status($previousScore !== null ? (float) $previousScore : null, $score, $patientOutcome->target_score !== null ? (float) $patientOutcome->target_score : null);

            $evaluation = PatientNursingOutcomeEvaluation::query()->create([
                'unit_id' => $patientOutcome->unit_id,
                'patient_id' => $patientOutcome->patient_id,
                'session_id' => $data['session_id'] ?? $patientOutcome->session_id,
                'patient_nursing_outcome_id' => $patientOutcome->id,
                'nursing_outcome_indicator_id' => $indicator?->id,
                'evaluated_at' => $data['evaluated_at'] ?? now(),
                'score' => $score,
                'previous_score' => $previousScore,
                'progress_status' => $progressStatus->value,
                'evaluator_notes' => $data['evaluator_notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $this->updatePatientOutcome($patientOutcome, $score, $progressStatus, $user);
            $this->recordTimeline($patientOutcome->refresh(), $evaluation, $user);

            $this->audit->success('nursing_sae.noc_evaluation_registered', $evaluation, [
                'patient_nursing_outcome_id' => $patientOutcome->id,
                'patient_id' => $patientOutcome->patient_id,
                'progress_status' => $progressStatus->value,
                'user_id' => $user->id,
            ]);

            return $evaluation->load(['patientOutcome.outcome', 'indicator']);
        });
    }

    private function indicator(PatientNursingOutcome $patientOutcome, ?int $indicatorId): ?NursingOutcomeIndicator
    {
        if ($indicatorId === null) {
            return null;
        }

        $indicator = NursingOutcomeIndicator::query()
            ->where('nursing_outcome_id', $patientOutcome->nursing_outcome_id)
            ->find($indicatorId);

        if (! $indicator) {
            throw ValidationException::withMessages(['nursing_outcome_indicator_id' => 'Indicador NOC inválido para este resultado.']);
        }

        return $indicator;
    }

    private function updatePatientOutcome(PatientNursingOutcome $patientOutcome, float $score, NursingOutcomeProgressStatus $progressStatus, User $user): void
    {
        $status = $this->progress->outcomeStatus($patientOutcome, $score);

        $patientOutcome->forceFill([
            'current_score' => $score,
            'status' => $status->value,
            'achieved_at' => $status === NursingOutcomeStatus::Achieved ? ($patientOutcome->achieved_at ?? now()) : $patientOutcome->achieved_at,
            'updated_by' => $user->id,
        ])->save();

        if ($progressStatus === NursingOutcomeProgressStatus::Worsened) {
            $this->audit->warning('nursing_sae.noc_relevant_worsening', $patientOutcome, [
                'patient_id' => $patientOutcome->patient_id,
                'current_score' => $score,
                'user_id' => $user->id,
            ]);
        }
    }

    private function recordTimeline(PatientNursingOutcome $patientOutcome, PatientNursingOutcomeEvaluation $evaluation, User $user): void
    {
        $isWorsening = $evaluation->progress_status === NursingOutcomeProgressStatus::Worsened->value;

        $this->timeline->automatic($patientOutcome->patient, [
            'event_type' => $isWorsening ? TimelineEventType::Alert->value : TimelineEventType::ClinicalNote->value,
            'category' => TimelineEventCategory::Nursing->value,
            'severity' => $isWorsening ? TimelineEventSeverity::Warning->value : TimelineEventSeverity::Info->value,
            'visibility' => TimelineEventVisibility::Normal->value,
            'title' => 'Avaliação NOC registrada',
            'description' => sprintf(
                '%s: score %s (%s).',
                $patientOutcome->outcome?->title ?? 'Resultado NOC',
                (string) $evaluation->score,
                $evaluation->display_progress_status
            ),
            'event_occurred_at' => $evaluation->evaluated_at,
            'requires_attention' => $isWorsening,
            'attention_reason' => $isWorsening ? 'Piora em indicador/resultados NOC.' : null,
            'metadata' => [
                'patient_nursing_outcome_id' => $patientOutcome->id,
                'evaluation_id' => $evaluation->id,
                'progress_status' => $evaluation->progress_status,
                'score' => (float) $evaluation->score,
                'previous_score' => $evaluation->previous_score !== null ? (float) $evaluation->previous_score : null,
            ],
        ], $user, $evaluation);
    }
}
