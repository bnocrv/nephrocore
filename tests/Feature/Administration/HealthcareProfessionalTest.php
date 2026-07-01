<?php

namespace Tests\Feature\Administration;

use App\Models\Audit\AuditLog;
use App\Models\User;
use App\Modules\Administration\Models\ProfessionalTeamMember;
use App\Modules\Administration\Services\HealthcareProfessionalService;
use App\Modules\Administration\Services\ProfessionalCapabilityService;
use App\Modules\Administration\Services\ProfessionalTeamService;
use App\Modules\Administration\Services\ProfessionalUnitAssignmentService;
use App\Modules\Core\Services\DashboardOverviewService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HealthcareProfessionalTest extends TestCase
{
    use DatabaseTransactions;

    private User $actor;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->actor = User::factory()->create(['role' => 'master', 'active' => true, 'is_active' => true]);
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Principal Profissionais', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_professional_rules_assignments_team_audit_and_dashboard(): void
    {
        $service = app(HealthcareProfessionalService::class);
        try {
            $service->create(['full_name' => 'Médico inválido', 'professional_type' => 'physician', 'professional_status' => 'active', 'primary_council' => 'coren', 'council_number' => '1'], $this->actor);
            $this->fail('CRM deveria ser obrigatório.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('primary_council', $e->errors());
        }$doctor = $service->create(['full_name' => 'Dra. Ana Nefro', 'professional_type' => 'physician', 'professional_status' => 'active', 'primary_council' => 'crm', 'council_number' => '123', 'council_state' => 'SP', 'active' => true], $this->actor);
        $assignment = app(ProfessionalUnitAssignmentService::class)->create($doctor, ['unit_id' => $this->unitId, 'role_name' => 'Nefrologista', 'assignment_type' => 'employee', 'active' => true, 'can_attend_patients' => true, 'can_prescribe' => true, 'can_sign_records' => true], $this->actor);
        $this->assertTrue(app(ProfessionalCapabilityService::class)->ensureCanPrescribe($doctor, $this->unitId)->is($doctor));
        $member = app(ProfessionalTeamService::class)->create(['unit_id' => $this->unitId, 'team_name' => 'HD manhã', 'professional_id' => $doctor->id, 'team_role' => 'physician', 'active' => true], $this->actor);
        $this->assertTrue(ProfessionalTeamMember::query()->find($member->id)->active);
        $this->assertTrue(AuditLog::query()->where('event', 'healthcare_professionals.assignment_created')->exists());
        session(['current_unit_id' => $this->unitId]);
        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($this->actor)->keyBy('key');
        $this->assertSame('1', $metrics->get('professionals_active')['value']);
        $service->update($doctor, ['professional_status' => 'suspended'], $this->actor);
        $this->expectException(ValidationException::class);
        app(ProfessionalCapabilityService::class)->ensureCanSign($doctor->refresh(), $this->unitId);
    }

    public function test_non_physician_cannot_receive_prescription_capability(): void
    {
        $nurse = app(HealthcareProfessionalService::class)->create(['full_name' => 'Enf. Lia', 'professional_type' => 'nurse', 'professional_status' => 'active', 'primary_council' => 'coren', 'council_number' => '9', 'active' => true], $this->actor);
        $this->expectException(ValidationException::class);
        app(ProfessionalUnitAssignmentService::class)->create($nurse, ['unit_id' => $this->unitId, 'role_name' => 'Enfermeira', 'assignment_type' => 'employee', 'can_prescribe' => true], $this->actor);
    }

    public function test_professional_pages_render(): void
    {
        $professional = app(HealthcareProfessionalService::class)->create(['full_name' => 'Dra. Página', 'professional_type' => 'physician', 'professional_status' => 'active', 'primary_council' => 'crm', 'council_number' => '77', 'active' => true], $this->actor);
        $this->actingAs($this->actor)->withSession(['current_unit_id' => $this->unitId])->get(route('administration.professionals.index'))->assertOk()->assertSee('Profissionais');
        $this->get(route('administration.professionals.show', $professional))->assertOk()->assertSee('Dra. Página');
        $this->get(route('administration.professional-teams.index'))->assertOk()->assertSee('Equipes profissionais');
    }
}
