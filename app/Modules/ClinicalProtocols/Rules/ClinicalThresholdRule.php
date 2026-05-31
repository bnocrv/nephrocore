<?php

namespace App\Modules\ClinicalProtocols\Rules;

class ClinicalThresholdRule
{
    public function __construct(
        public readonly string $metric,
        public readonly string $operator,
        public readonly mixed $threshold,
    ) {}
}
