<?php

namespace App\Modules\Scheduling\Services;

use App\Modules\Scheduling\Contracts\SchedulingRuleContract;
use App\Modules\Scheduling\Models\SchedulingRule;
use App\Modules\Scheduling\Rules\HemodialysisPrescriptionRule;
use App\Modules\Scheduling\Rules\MachineAvailabilityRule;
use App\Modules\Scheduling\Rules\PatientOverlapRule;
use App\Modules\Scheduling\Rules\ProfessionalAvailabilityRule;
use App\Modules\Scheduling\Rules\ProfessionalOverlapRule;
use App\Modules\Scheduling\Rules\RecurrenceConflictRule;
use App\Modules\Scheduling\Rules\RoomAvailabilityRule;
use App\Modules\Scheduling\Rules\ScheduleBlockRule;
use App\Modules\Scheduling\Rules\StationAvailabilityRule;
use App\Modules\Scheduling\Rules\VascularAccessRule;
use App\Modules\Scheduling\Rules\WorkloadLimitRule;
use Illuminate\Support\Collection;

class SchedulingRuleRegistryService
{
    public function classMap(): array
    {
        return [
            'ProfessionalAvailabilityRule' => ProfessionalAvailabilityRule::class,
            'ProfessionalOverlapRule' => ProfessionalOverlapRule::class,
            'PatientOverlapRule' => PatientOverlapRule::class,
            'RoomAvailabilityRule' => RoomAvailabilityRule::class,
            'StationAvailabilityRule' => StationAvailabilityRule::class,
            'MachineAvailabilityRule' => MachineAvailabilityRule::class,
            'HemodialysisPrescriptionRule' => HemodialysisPrescriptionRule::class,
            'VascularAccessRule' => VascularAccessRule::class,
            'ScheduleBlockRule' => ScheduleBlockRule::class,
            'WorkloadLimitRule' => WorkloadLimitRule::class,
            'RecurrenceConflictRule' => RecurrenceConflictRule::class,
        ];
    }

    public function activeRules(string $contextType, ?int $unitId = null): Collection
    {
        return SchedulingRule::query()
            ->active()
            ->where('context_type', $contextType)
            ->where(fn ($query) => $query->whereNull('unit_id')->when($unitId, fn ($query) => $query->orWhere('unit_id', $unitId)))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (SchedulingRule $record): array => ['record' => $record, 'rule' => $this->make($record->code)])
            ->filter(fn (array $item): bool => $item['rule'] instanceof SchedulingRuleContract && $item['rule']->appliesTo($contextType))
            ->values();
    }

    public function make(string $code): ?SchedulingRuleContract
    {
        $class = $this->classMap()[$code] ?? null;

        return $class ? app($class) : null;
    }
}
