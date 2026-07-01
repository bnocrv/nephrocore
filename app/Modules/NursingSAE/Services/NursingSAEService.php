<?php

namespace App\Modules\NursingSAE\Services;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingSAE\Enums\NursingEvolutionType;
use App\Modules\NursingSAE\Enums\NursingSAEStatus;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use Illuminate\Validation\ValidationException;

class NursingSAEService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function open(Patient $patient, ?HemodialysisSession $session, User $user, array $data = []): NursingSAERecord
    {
        $record = NursingSAERecord::query()->create([
            'patient_id' => $patient->id,
            'session_id' => $session?->id,
            'unit_id' => $session?->unit_id ?? $patient->unit_id,
            'status' => NursingSAEStatus::Open->value,
            'opened_by' => $user->id,
            'opened_at' => $data['opened_at'] ?? now(),
        ]);

        $this->audit->success('nursing_sae.opened', $record, ['patient_id' => $patient->id, 'session_id' => $session?->id]);

        return $record->load(['patient', 'session']);
    }

    public function close(NursingSAERecord $record, User $user): NursingSAERecord
    {
        $record->loadCount(['diagnoses', 'carePlans'])->load(['history', 'evolutions']);
        $errors = [];
        if (! $record->history) {
            $errors['history'] = 'Histórico de enfermagem obrigatório para fechamento.';
        }
        if ($record->diagnoses_count < 1) {
            $errors['diagnoses'] = 'Pelo menos um diagnóstico de enfermagem é obrigatório.';
        }
        if ($record->care_plans_count < 1) {
            $errors['care_plans'] = 'Pelo menos um plano de cuidado é obrigatório.';
        }
        if (! $record->evolutions->contains('evolution_type', NursingEvolutionType::Discharge->value)) {
            $errors['final_evolution'] = 'Evolução final/alta obrigatória para fechamento.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $record->forceFill(['status' => NursingSAEStatus::Closed->value, 'closed_by' => $user->id, 'closed_at' => now()])->save();
        $this->audit->success('nursing_sae.closed', $record, ['closed_by' => $user->id]);

        return $record->refresh();
    }
}
