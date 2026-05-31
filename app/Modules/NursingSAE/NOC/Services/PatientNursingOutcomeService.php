<?php

namespace App\Modules\NursingSAE\NOC\Services;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\NOC\Enums\NursingOutcomeStatus;
use App\Modules\NursingSAE\NOC\Models\NursingOutcome;
use App\Modules\NursingSAE\NOC\Models\PatientNursingOutcome;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientNursingOutcomeService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NursingOutcomeProgressService $progress,
    ) {}

    public function link(Patient $patient, NursingOutcome $outcome, array $data, User $user): PatientNursingOutcome
    {
        if (! $outcome->active) {
            throw ValidationException::withMessages(['nursing_outcome_id' => 'Resultado NOC inativo não pode ser vinculado ao paciente.']);
        }

        return DB::transaction(function () use ($patient, $outcome, $data, $user): PatientNursingOutcome {
            $patientOutcome = PatientNursingOutcome::query()->create([
                'unit_id' => $data['unit_id'] ?? $patient->unit_id,
                'patient_id' => $patient->id,
                'session_id' => $data['session_id'] ?? null,
                'nursing_diagnosis_id' => $data['nursing_diagnosis_id'] ?? null,
                'nursing_intervention_id' => $data['nursing_intervention_id'] ?? null,
                'nursing_outcome_id' => $outcome->id,
                'status' => $data['status'] ?? NursingOutcomeStatus::Active->value,
                'baseline_score' => $data['baseline_score'] ?? null,
                'target_score' => $data['target_score'] ?? null,
                'current_score' => $data['current_score'] ?? $data['baseline_score'] ?? null,
                'started_at' => $data['started_at'] ?? now(),
                'target_date' => $data['target_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $this->audit->success('nursing_sae.noc_patient_outcome_linked', $patientOutcome, [
                'patient_id' => $patient->id,
                'nursing_outcome_id' => $outcome->id,
                'user_id' => $user->id,
            ]);

            return $patientOutcome->load(['patient', 'outcome.indicators', 'nursingDiagnosis', 'nursingIntervention']);
        });
    }

    public function defineTarget(PatientNursingOutcome $patientOutcome, ?float $baseline, float $target, User $user, ?string $notes = null): PatientNursingOutcome
    {
        $patientOutcome->forceFill([
            'baseline_score' => $baseline ?? $patientOutcome->baseline_score,
            'target_score' => $target,
            'notes' => $notes ?? $patientOutcome->notes,
            'updated_by' => $user->id,
        ])->save();

        $this->audit->success('nursing_sae.noc_target_defined', $patientOutcome, ['user_id' => $user->id, 'target_score' => $target]);

        return $patientOutcome->refresh();
    }

    public function markAchieved(PatientNursingOutcome $patientOutcome, User $user): PatientNursingOutcome
    {
        $patientOutcome->forceFill([
            'status' => NursingOutcomeStatus::Achieved->value,
            'achieved_at' => $patientOutcome->achieved_at ?? now(),
            'updated_by' => $user->id,
        ])->save();

        $this->audit->success('nursing_sae.noc_patient_outcome_achieved', $patientOutcome, ['user_id' => $user->id]);

        return $patientOutcome->refresh();
    }

    public function assistentialSummary(Patient $patient): array
    {
        $outcomes = $patient->nursingOutcomes()->with(['outcome', 'evaluations'])->latest('started_at')->get();

        return [
            'patient_id' => $patient->id,
            'total' => $outcomes->count(),
            'active' => $outcomes->where('status', NursingOutcomeStatus::Active->value)->count(),
            'achieved' => $outcomes->where('status', NursingOutcomeStatus::Achieved->value)->count(),
            'worsened' => $outcomes->filter(fn (PatientNursingOutcome $outcome): bool => $outcome->latestEvaluation?->progress_status === 'worsened')->count(),
            'outcomes' => $outcomes->map(fn (PatientNursingOutcome $outcome): array => $this->progress->summary($outcome))->values()->all(),
        ];
    }
}
