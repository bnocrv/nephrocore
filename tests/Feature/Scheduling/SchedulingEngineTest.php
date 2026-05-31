<?php

namespace Tests\Feature\Scheduling;

use App\Models\User;
use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Models\SchedulingConflict;
use App\Modules\Scheduling\Models\SchedulingRule;
use App\Modules\Scheduling\Models\SchedulingSuggestion;
use App\Modules\Scheduling\Services\SchedulingEngineService;
use Database\Seeders\SchedulingRuleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SchedulingEngineTest extends TestCase
{
    use DatabaseTransactions;

    public function test_active_rule_executes_and_generates_warning_conflict_for_missing_hd_prescription(): void
    {
        $this->seed(SchedulingRuleSeeder::class);
        $actor = User::factory()->create();

        $result = app(SchedulingEngineService::class)->evaluate(SchedulingContextType::HemodialysisSchedule->value, [
            'unit_id' => 1,
            'patient_id' => 999,
            'station_id' => null,
            'machine_id' => null,
            'starts_at' => now()->addDay()->setTime(8, 0),
            'ends_at' => now()->addDay()->setTime(12, 0),
        ], $actor);

        $this->assertFalse($result['blocked']);
        $this->assertDatabaseHas('scheduling_conflicts', ['conflict_type' => 'missing_prescription', 'severity' => 'warning']);
        $this->assertDatabaseHas('scheduling_conflicts', ['conflict_type' => 'missing_vascular_access', 'severity' => 'warning']);
    }

    public function test_blocking_conflict_generates_suggestions_and_is_auditable(): void
    {
        SchedulingRule::query()->create([
            'name' => 'Recorrência',
            'code' => 'RecurrenceConflictRule',
            'rule_type' => 'recurrence',
            'context_type' => SchedulingContextType::HemodialysisSchedule->value,
            'severity' => 'blocking',
            'active' => true,
            'blocks_scheduling' => true,
        ]);

        $result = app(SchedulingEngineService::class)->evaluate(SchedulingContextType::HemodialysisSchedule->value, [
            'unit_id' => 1,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(4),
            'future_collisions' => 2,
        ], User::factory()->create());

        $this->assertTrue($result['blocked']);
        $this->assertGreaterThanOrEqual(1, SchedulingConflict::query()->count());
        $this->assertGreaterThanOrEqual(1, SchedulingSuggestion::query()->count());
        $this->assertDatabaseHas('scheduling_rule_executions', ['result_status' => 'blocked']);
    }
}
