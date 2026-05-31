<?php

namespace App\Modules\ClinicalProtocols\Actions;

use App\Modules\ClinicalProtocols\Models\ClinicalProtocolExecution;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocolTask;

class CreateClinicalProtocolTaskAction
{
    public function execute(ClinicalProtocolExecution $execution, array $payload): ClinicalProtocolTask
    {
        return $execution->tasks()->create($payload + ['unit_id' => $execution->unit_id]);
    }
}
