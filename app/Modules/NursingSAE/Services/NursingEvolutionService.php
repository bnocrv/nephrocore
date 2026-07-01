<?php

namespace App\Modules\NursingSAE\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\Models\NursingEvolution;
use App\Modules\NursingSAE\Models\NursingSAERecord;

class NursingEvolutionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(NursingSAERecord $record, array $data, User $user): NursingEvolution
    {
        $evolution = $record->evolutions()->create($data + ['session_id' => $data['session_id'] ?? $record->session_id, 'recorded_by' => $user->id, 'recorded_at' => $data['recorded_at'] ?? now()]);
        $this->audit->success('nursing_sae.evolution_recorded', $evolution, ['record_id' => $record->id]);

        return $evolution;
    }
}
