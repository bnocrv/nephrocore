<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Scheduling\DTOs\SchedulingRuleResult;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;

class RoomAvailabilityRule extends BaseSchedulingRule
{
    public function code(): string
    {
        return 'RoomAvailabilityRule';
    }

    protected function contexts(): array
    {
        return ['hemodialysis_schedule', 'hemodialysis_session', 'room'];
    }

    public function evaluate(array $context): SchedulingRuleResult
    {
        if (empty($context['room_id'])) {
            return SchedulingRuleResult::pass();
        }
        $room = DialysisRoom::query()->find($context['room_id']);
        if ($room && ($room->active ?? true) && ! in_array($room->status, ['blocked', 'maintenance', 'inactive'], true)) {
            return SchedulingRuleResult::pass();
        }

        return SchedulingRuleResult::block([[
            'conflict_type' => SchedulingConflictType::RoomUnavailable->value,
            'severity' => SchedulingSeverity::Blocking->value,
            'title' => 'Sala indisponível',
            'description' => 'Sala inativa, bloqueada ou em manutenção.',
        ]], [], ['Sala indisponível.']);
    }
}
