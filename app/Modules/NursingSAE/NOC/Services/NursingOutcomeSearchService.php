<?php

namespace App\Modules\NursingSAE\NOC\Services;

use App\Modules\NursingSAE\NOC\Enums\NursingOutcomeProgressStatus;
use App\Modules\NursingSAE\NOC\Enums\NursingOutcomeStatus;
use App\Modules\NursingSAE\NOC\Models\NursingOutcome;
use App\Modules\NursingSAE\NOC\Models\PatientNursingOutcome;
use App\Modules\NursingSAE\NOC\Models\PatientNursingOutcomeEvaluation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class NursingOutcomeSearchService
{
    public function catalog(array $filters = [])
    {
        return NursingOutcome::query()
            ->with('activeIndicators')
            ->when($filters['term'] ?? null, fn (Builder $query, string $term) => $query->where(function (Builder $query) use ($term): void {
                $query->where('code', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            }))
            ->when($filters['domain'] ?? null, fn (Builder $query, string $domain) => $query->where('domain', $domain))
            ->when($filters['class'] ?? null, fn (Builder $query, string $class) => $query->where('class', $class))
            ->when(($filters['active'] ?? true) !== null, fn (Builder $query) => $query->where('active', (bool) ($filters['active'] ?? true)))
            ->orderBy('code')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function patientOutcomes(array $filters = [])
    {
        return PatientNursingOutcome::query()
            ->with(['patient', 'outcome', 'nursingDiagnosis', 'nursingIntervention', 'latestEvaluation'])
            ->forCurrentUnit()
            ->when($filters['patient_id'] ?? null, fn (Builder $query, int $patientId) => $query->where('patient_id', $patientId))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['nursing_diagnosis_id'] ?? null, fn (Builder $query, int $diagnosisId) => $query->where('nursing_diagnosis_id', $diagnosisId))
            ->when($filters['nursing_intervention_id'] ?? null, fn (Builder $query, int $interventionId) => $query->where('nursing_intervention_id', $interventionId))
            ->latest('started_at')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function dashboard(?int $unitId = null): array
    {
        $base = PatientNursingOutcome::query()->when($unitId, fn (Builder $query) => $query->where('unit_id', $unitId))->forCurrentUnit();
        $evaluations = PatientNursingOutcomeEvaluation::query()->when($unitId, fn (Builder $query) => $query->where('unit_id', $unitId))->forCurrentUnit();

        return [
            'active_outcomes' => (clone $base)->where('status', NursingOutcomeStatus::Active->value)->count(),
            'achieved_outcomes' => (clone $base)->where('status', NursingOutcomeStatus::Achieved->value)->count(),
            'partially_achieved_outcomes' => (clone $base)->where('status', NursingOutcomeStatus::PartiallyAchieved->value)->count(),
            'overdue_targets' => (clone $base)->where('status', NursingOutcomeStatus::Active->value)->whereDate('target_date', '<', today())->count(),
            'evaluations_today' => (clone $evaluations)->whereDate('evaluated_at', today())->count(),
            'worsened_today' => (clone $evaluations)->whereDate('evaluated_at', today())->where('progress_status', NursingOutcomeProgressStatus::Worsened->value)->count(),
            'progress_distribution' => $this->progressDistribution($unitId),
        ];
    }

    private function progressDistribution(?int $unitId = null): Collection
    {
        return PatientNursingOutcomeEvaluation::query()
            ->when($unitId, fn (Builder $query) => $query->where('unit_id', $unitId))
            ->forCurrentUnit()
            ->selectRaw('progress_status, count(*) as total')
            ->groupBy('progress_status')
            ->get()
            ->map(fn (PatientNursingOutcomeEvaluation $row): array => [
                'status' => $row->progress_status,
                'label' => NursingOutcomeProgressStatus::tryFrom((string) $row->progress_status)?->label() ?? 'Não avaliável',
                'total' => (int) $row->total,
            ]);
    }
}
