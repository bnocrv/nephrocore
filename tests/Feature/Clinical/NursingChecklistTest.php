<?php

namespace Tests\Feature\Clinical;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Core\Services\DashboardOverviewService;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingChecklists\Enums\NursingChecklistContextType;
use App\Modules\NursingChecklists\Enums\NursingChecklistItemStatus;
use App\Modules\NursingChecklists\Enums\NursingChecklistItemType;
use App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus;
use App\Modules\NursingChecklists\Enums\NursingChecklistType;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplate;
use App\Modules\NursingChecklists\Services\NursingChecklistAutomationService;
use App\Modules\NursingChecklists\Services\NursingChecklistRunService;
use App\Modules\NursingChecklists\Services\NursingChecklistTemplateService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NursingChecklistTest extends TestCase
{
    use DatabaseTransactions;

    private User $nurse;

    private int $unitId;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Checklist'));
        session(['current_unit_id' => $this->unitId]);
        $this->nurse = $this->userWithRole('nurse');
        $this->patient = Patient::query()->create([
            'unit_id' => $this->unitId,
            'registration_number' => 'NCL-'.uniqid(),
            'full_name' => 'Paciente Checklist',
            'birth_date' => now()->subYears(48),
            'gender' => 'female',
            'status' => 'active',
            'active' => true,
            'lgpd_consent' => true,
        ]);
    }

    public function test_template_item_run_required_block_completion_signature_timeline_audit_and_dashboard(): void
    {
        $template = app(NursingChecklistTemplateService::class)->create([
            'unit_id' => $this->unitId,
            'name' => 'Checklist Segurança Teste',
            'code' => 'ncl_test',
            'checklist_type' => NursingChecklistType::PreDialysis->value,
            'context_type' => NursingChecklistContextType::Patient->value,
            'active' => true,
            'requires_signature' => true,
        ], $this->nurse);

        $item = app(NursingChecklistTemplateService::class)->createItem($template, [
            'label' => 'confirmar identificação do paciente',
            'item_type' => NursingChecklistItemType::Confirmation->value,
            'required' => true,
            'expected_value' => 'sim',
            'blocks_completion' => true,
            'generates_alert' => true,
        ]);

        $run = app(NursingChecklistRunService::class)->start($template, [
            'unit_id' => $this->unitId,
            'patient_id' => $this->patient->id,
        ], $this->nurse);

        $this->assertDatabaseHas('nursing_checklist_runs', ['id' => $run->id, 'status' => NursingChecklistRunStatus::InProgress->value]);
        $this->expectException(ValidationException::class);
        app(NursingChecklistRunService::class)->complete($run->refresh(), $this->nurse);
    }

    public function test_answering_critical_failure_generates_alert_and_session_integration_then_completion_works(): void
    {
        $session = $this->hdSession();
        $template = NursingChecklistTemplate::query()->create([
            'unit_id' => null,
            'name' => 'Checklist Pré-HD Obrigatório',
            'code' => 'pre_hd_test_'.uniqid(),
            'checklist_type' => NursingChecklistType::PreDialysis->value,
            'context_type' => NursingChecklistContextType::HemodialysisSession->value,
            'active' => true,
            'requires_signature' => true,
            'metadata' => ['required_for_session_flow' => true],
        ]);
        $template->items()->create(['label' => 'confirmar prescrição dialítica aplicada', 'item_type' => NursingChecklistItemType::Confirmation->value, 'required' => true, 'expected_value' => 'sim', 'blocks_completion' => true, 'generates_alert' => true]);

        $this->expectException(ValidationException::class);
        app(NursingChecklistAutomationService::class)->requireCompletedForStart($session);
    }

    public function test_full_session_run_alert_rbac_multiunit_and_dashboard_metrics(): void
    {
        $session = $this->hdSession();
        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra Unidade Checklist'));
        $template = NursingChecklistTemplate::query()->create([
            'unit_id' => null,
            'name' => 'Checklist Pós-HD Teste',
            'code' => 'post_hd_test_'.uniqid(),
            'checklist_type' => NursingChecklistType::PostDialysis->value,
            'context_type' => NursingChecklistContextType::HemodialysisSession->value,
            'active' => true,
            'requires_signature' => true,
        ]);
        $template->items()->create(['label' => 'verificar hemostasia', 'item_type' => NursingChecklistItemType::Confirmation->value, 'required' => true, 'expected_value' => 'adequada', 'blocks_completion' => true, 'generates_alert' => true]);

        $run = app(NursingChecklistAutomationService::class)->startForSession($session, $template, $this->nurse);
        $runItem = $run->runItems()->firstOrFail();
        app(NursingChecklistRunService::class)->answerItem($run, $runItem, ['value' => 'inadequada', 'checked' => true], $this->nurse);

        $this->assertSame(NursingChecklistRunStatus::Blocked->value, $run->fresh()->status);
        $this->assertDatabaseHas('hemodialysis_monitoring_alerts', ['hemodialysis_session_id' => $session->id, 'code' => 'NURSING_CHECKLIST_CRITICAL']);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'title' => 'Item crítico do checklist falhou']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_checklist.critical_failure']);

        app(NursingChecklistRunService::class)->answerItem($run->refresh(), $runItem->refresh(), ['value' => 'adequada', 'checked' => true, 'status' => NursingChecklistItemStatus::Completed->value], $this->nurse);
        app(NursingChecklistRunService::class)->complete($run->refresh(), $this->nurse);
        app(NursingChecklistRunService::class)->sign($run->refresh(), $this->nurse);
        $this->assertNotNull($run->fresh()->signed_at);

        $overview = app(DashboardOverviewService::class)->getExecutiveMetrics($this->nurse);
        $this->assertTrue($overview->contains('key', 'nursing_checklists_shift_done'));
        $this->assertTrue($this->nurse->hasPermission('nursing_checklists.run'));
        $this->assertFalse(NursingChecklistRun::query()->where('unit_id', $otherUnit)->exists());
        $this->assertGreaterThanOrEqual(1, HemodialysisMonitoringAlert::query()->where('unit_id', $this->unitId)->count());
    }

    private function hdSession(): HemodialysisSession
    {
        return HemodialysisSession::query()->create([
            'unit_id' => $this->unitId,
            'patient_id' => $this->patient->id,
            'session_number' => 'NCL-HD-'.uniqid(),
            'session_date' => today(),
            'shift' => HemodialysisSessionShift::Morning->value,
            'status' => HemodialysisSessionStatus::Scheduled->value,
            'session_type' => HemodialysisSessionType::Routine->value,
        ]);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);

        return $user->refresh();
    }

    private function unitData(string $name): array
    {
        $data = ['name' => $name, 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('units', 'uuid')) {
            $data['uuid'] = (string) Str::uuid();
        }
        if (Schema::hasColumn('units', 'code')) {
            $data['code'] = 'NCL'.random_int(100, 999);
        }
        if (Schema::hasColumn('units', 'legal_name')) {
            $data['legal_name'] = $name;
        }
        if (Schema::hasColumn('units', 'tax_id')) {
            $data['tax_id'] = (string) random_int(10000000000000, 99999999999999);
        }
        if (Schema::hasColumn('units', 'active')) {
            $data['active'] = true;
        }
        if (Schema::hasColumn('units', 'is_active')) {
            $data['is_active'] = true;
        }

        return $data;
    }
}
