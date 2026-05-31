<?php

namespace App\Modules\NursingSAE\NOC\Services;

use App\Modules\NursingSAE\NOC\Enums\NursingOutcomeProgressStatus;
use App\Modules\NursingSAE\NOC\Enums\NursingOutcomeStatus;
use App\Modules\NursingSAE\NOC\Models\PatientNursingOutcome;

class NursingOutcomeProgressService
{
    public function status(?float $previousScore, float $score, ?float $targetScore = null): NursingOutcomeProgressStatus
    {
        if ($targetScore !== null && $score >= $targetScore) {
            return NursingOutcomeProgressStatus::Achieved;
        }

        if ($previousScore === null) {
            return NursingOutcomeProgressStatus::NotEvaluable;
        }

        return match (true) {
            $score > $previousScore => NursingOutcomeProgressStatus::Improved,
            $score < $previousScore => NursingOutcomeProgressStatus::Worsened,
            default => NursingOutcomeProgressStatus::Stable,
        };
    }

    public function outcomeStatus(PatientNursingOutcome $outcome, float $score): NursingOutcomeStatus
    {
        if ($outcome->target_score !== null && $score >= (float) $outcome->target_score) {
            return NursingOutcomeStatus::Achieved;
        }

        return NursingOutcomeStatus::Active;
    }

    public function summary(PatientNursingOutcome $outcome): array
    {
        $evaluations = $outcome->evaluations()->oldest('evaluated_at')->get();
        $first = $evaluations->first();
        $last = $evaluations->last();

        return [
            'patient_outcome_id' => $outcome->id,
            'outcome' => $outcome->outcome?->title,
            'status' => $outcome->status,
            'status_label' => $outcome->display_status,
            'baseline_score' => $outcome->baseline_score !== null ? (float) $outcome->baseline_score : null,
            'target_score' => $outcome->target_score !== null ? (float) $outcome->target_score : null,
            'current_score' => $outcome->current_score !== null ? (float) $outcome->current_score : null,
            'progress_percentage' => $outcome->progress_percentage,
            'first_score' => $first?->score !== null ? (float) $first->score : null,
            'last_score' => $last?->score !== null ? (float) $last->score : null,
            'evaluations_count' => $evaluations->count(),
            'last_evaluated_at' => $last?->evaluated_at,
        ];
    }
}
