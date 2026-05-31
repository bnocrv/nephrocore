<?php

namespace App\Modules\Scheduling\Services;

class SchedulingRecurrenceService
{
    public function validate(array $context): array
    {
        return ['valid' => (int) ($context['future_collisions'] ?? 0) === 0, 'future_collisions' => (int) ($context['future_collisions'] ?? 0)];
    }
}
