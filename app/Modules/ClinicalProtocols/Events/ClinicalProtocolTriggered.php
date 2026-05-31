<?php

namespace App\Modules\ClinicalProtocols\Events;

use App\Modules\ClinicalProtocols\Models\ClinicalProtocolExecution;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ClinicalProtocolTriggered
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly ClinicalProtocolExecution $execution) {}
}
