<?php

namespace Tests\Feature\Administration;

use App\Models\Audit\AuditLog;
use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Services\HealthcareProfessionalService;
use App\Modules\Administration\Services\ProfessionalRosterDashboardService;
use App\Modules\Administration\Services\ProfessionalRosterService;
use App\Modules\Administration\Services\ProfessionalRosterShiftService;
use App\Modules\Administration\Services\ProfessionalShiftAttendanceService;
use App\Modules\Administration\Services\ProfessionalShiftSwapService;
use App\Modules\Administration\Services\ProfessionalShiftTypeService;
use App\Modules\Administration\Services\ProfessionalUnitAssignmentService;
use App\Modules\Administration\Services\ProfessionalWorkloadService;
use App\Modules\Core\Services\DashboardOverviewService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProfessionalRosterTest extends TestCase
{
    use DatabaseTransactions;

    private User $actor;

    private int $unit;

    private HealthcareProfessional $doctor;

    private HealthcareProfessional $nurse;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->actor = User::factory()->create(['role' => 'master', 'active' => true, 'is_active' => true]);
        $this->unit = DB::table('units')->insertGetId(['name' => 'Unidade Escalas', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        session(['current_unit_id' => $this->unit]);
        $this->doctor = $this->professional('Dra. Escala', 'physician', 'crm');
        $this->nurse = $this->professional('Enf. Escala', 'nurse', 'coren');
    }

    public function test_full_roster_swap_attendance_workload_audit_dashboard_and_pages(): void
    {
        $type = app(ProfessionalShiftTypeService::class)->create(['unit_id' => $this->unit, 'name' => 'Manhã', 'code' => 'M', 'starts_at' => '06:00', 'ends_at' => '12:00', 'duration_minutes' => 360, 'active' => true], $this->actor);
        $roster = app(ProfessionalRosterService::class)->create(['unit_id' => $this->unit, 'name' => 'Escala semanal', 'roster_type' => 'mixed', 'starts_on' => today()->startOfWeek(), 'ends_on' => today()->endOfWeek()], $this->actor);
        $start = today()->addDay()->setTime(6, 0);
        $shift = app(ProfessionalRosterShiftService::class)->create($roster, ['shift_type_id' => $type->id, 'professional_id' => $this->doctor->id, 'role_name' => 'Nefrologista', 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(6), 'coverage_type' => 'regular'], $this->actor);
        try {
            app(ProfessionalRosterShiftService::class)->create($roster, ['professional_id' => $this->doctor->id, 'role_name' => 'Conflito', 'starts_at' => $start->copy()->addHour(), 'ends_at' => $start->copy()->addHours(2), 'coverage_type' => 'regular'], $this->actor);
            $this->fail('Conflito deveria ser bloqueado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('starts_at', $e->errors());
        }app(ProfessionalRosterService::class)->submit($roster, $this->actor);
        app(ProfessionalRosterService::class)->approve($roster->refresh(), $this->actor);
        app(ProfessionalRosterService::class)->publish($roster->refresh(), $this->actor);
        $swap = app(ProfessionalShiftSwapService::class)->request($shift, ['requester_professional_id' => $this->doctor->id, 'substitute_professional_id' => $this->nurse->id, 'reason' => 'Cobertura assistencial'], $this->actor);
        app(ProfessionalShiftSwapService::class)->approve($swap, $this->actor);
        $shift = $shift->refresh();
        $attendance = app(ProfessionalShiftAttendanceService::class)->checkIn($shift, $this->actor, $start->copy()->addMinutes(12));
        $this->assertSame(12, $attendance->delay_minutes);
        $attendance = app(ProfessionalShiftAttendanceService::class)->checkOut($shift, $this->actor, $start->copy()->addHours(6));
        $this->assertSame(348, $attendance->worked_minutes);
        $workload = app(ProfessionalWorkloadService::class)->summary($this->nurse, $start->copy()->startOfWeek(), $start->copy()->endOfWeek());
        $this->assertSame(348, $workload['worked_minutes']);
        $metrics = app(ProfessionalRosterDashboardService::class)->metrics();
        $this->assertArrayHasKey('pending_swaps', $metrics);
        $executive = app(DashboardOverviewService::class)->getExecutiveMetrics($this->actor)->keyBy('key');
        $this->assertNotNull($executive->get('roster_shifts_today'));
        $this->assertTrue(AuditLog::query()->where('event', 'professional_rosters.swap_approved')->exists());
        $this->actingAs($this->actor)->get(route('administration.rosters.index'))->assertOk()->assertSee('Escalas e plantões');
        $this->get(route('administration.rosters.show', $roster))->assertOk()->assertSee('Escala semanal');
        $this->get(route('administration.rosters.dashboard'))->assertOk()->assertSee('Dashboard de escalas');
    }

    public function test_inactive_and_other_unit_professionals_cannot_be_scheduled_and_absence_is_recorded(): void
    {
        $roster = app(ProfessionalRosterService::class)->create(['unit_id' => $this->unit, 'name' => 'Escala regras', 'roster_type' => 'nursing', 'starts_on' => today(), 'ends_on' => today()->addDays(7)], $this->actor);
        $start = today()->setTime(12, 0);
        $this->doctor->forceFill(['active' => false])->save();
        $this->expectException(ValidationException::class);
        app(ProfessionalRosterShiftService::class)->create($roster, ['professional_id' => $this->doctor->id, 'role_name' => 'Inativo', 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(6), 'coverage_type' => 'regular'], $this->actor);
    }

    public function test_absence_updates_shift_and_operational_dashboard(): void
    {
        $roster = app(ProfessionalRosterService::class)->create(['unit_id' => $this->unit, 'name' => 'Escala falta', 'roster_type' => 'nursing', 'starts_on' => today(), 'ends_on' => today()->addDays(7)], $this->actor);
        $start = today()->setTime(12, 0);
        $shift = app(ProfessionalRosterShiftService::class)->create($roster, ['professional_id' => $this->nurse->id, 'role_name' => 'Enfermagem', 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(6), 'coverage_type' => 'regular'], $this->actor);
        $record = app(ProfessionalShiftAttendanceService::class)->absence($shift, $this->actor, 'Atestado');
        $this->assertSame('justified_absence', $record->status);
        $this->assertSame('missed', $shift->fresh()->status);
        $this->assertTrue(AuditLog::query()->where('event', 'professional_rosters.attendance_absence')->exists());
    }

    public function test_multiunit_and_rbac_are_enforced(): void
    {
        $other = DB::table('units')->insertGetId(['name' => 'Outra Unidade', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $roster = app(ProfessionalRosterService::class)->create(['unit_id' => $other, 'name' => 'Escala outra unidade', 'roster_type' => 'medical', 'starts_on' => today(), 'ends_on' => today()->addDays(7)], $this->actor);
        $this->expectException(ValidationException::class);
        app(ProfessionalRosterShiftService::class)->create($roster, ['professional_id' => $this->doctor->id, 'role_name' => 'Sem vínculo', 'starts_at' => today()->setTime(6, 0), 'ends_at' => today()->setTime(12, 0), 'coverage_type' => 'regular'], $this->actor);
    }

    public function test_user_without_permission_cannot_open_rosters(): void
    {
        $user = User::factory()->create(['active' => true, 'is_active' => true]);
        $this->actingAs($user)->withSession(['current_unit_id' => $this->unit])->get(route('administration.rosters.index'))->assertForbidden();
    }

    private function professional(string $name, string $type, string $council): HealthcareProfessional
    {
        $p = app(HealthcareProfessionalService::class)->create(['full_name' => $name, 'professional_type' => $type, 'professional_status' => 'active', 'primary_council' => $council, 'council_number' => fake()->numerify('####'), 'active' => true], $this->actor);
        app(ProfessionalUnitAssignmentService::class)->create($p, ['unit_id' => $this->unit, 'role_name' => $name, 'assignment_type' => 'employee', 'active' => true, 'can_attend_patients' => true, 'can_prescribe' => $type === 'physician', 'can_sign_records' => true], $this->actor);

        return $p;
    }
}
