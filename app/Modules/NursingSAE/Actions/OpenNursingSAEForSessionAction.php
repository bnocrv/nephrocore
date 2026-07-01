<?php

namespace App\Modules\NursingSAE\Actions;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\Services\NursingSAEService;

class OpenNursingSAEForSessionAction
{
    public function __construct(private readonly NursingSAEService $service) {}

    public function execute(HemodialysisSession $session, User $user): NursingSAERecord
    {
        return NursingSAERecord::query()->where('session_id', $session->id)->open()->first() ?: $this->service->open($session->patient, $session, $user);
    }
}
