<?php

namespace App\Modules\ClinicalProtocols\DTOs;

class ClinicalProtocolEvaluationResult
{
    public function __construct(
        public readonly bool $triggered,
        public readonly array $matchedRules = [],
        public readonly array $context = [],
    ) {}
}
