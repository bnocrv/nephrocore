<?php

namespace App\Modules\NursingSAE\DTOs;

class NursingSAEWorkflowState
{
    public function __construct(public bool $hasHistory, public int $diagnoses, public int $carePlans, public bool $hasFinalEvolution) {}

    public function canClose(): bool
    {
        return $this->hasHistory && $this->diagnoses > 0 && $this->carePlans > 0 && $this->hasFinalEvolution;
    }
}
