<?php

namespace App\Modules\NursingSAE\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\Models\NursingHistory;
use App\Modules\NursingSAE\Models\NursingSAERecord;

class NursingHistoryService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function save(NursingSAERecord $record, array $data, User $user): NursingHistory
    {
        $history = $record->history()->updateOrCreate(['sae_record_id' => $record->id], $data + ['collected_by' => $user->id, 'collected_at' => $data['collected_at'] ?? now()]);
        $this->audit->success('nursing_sae.history_recorded', $record, ['history_id' => $history->id]);

        return $history;
    }
}
