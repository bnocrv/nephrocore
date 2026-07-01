<?php

namespace Tests\Feature\Sus;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Sus\Enums\SusBillingType;
use App\Modules\Sus\Enums\SusGlossSeverity;
use App\Modules\Sus\Enums\SusGlossType;
use App\Modules\Sus\Models\SusCompetency;
use App\Modules\Sus\Services\SusApacService;
use App\Modules\Sus\Services\SusBillingService;
use App\Modules\Sus\Services\SusBpaService;
use App\Modules\Sus\Services\SusCompetencyService;
use App\Modules\Sus\Services\SusDashboardService;
use App\Modules\Sus\Services\SusGlossService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SusBillingEnterpriseTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    private User $billing;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade SUS', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        session(['current_unit_id' => $this->unitId]);
        $this->billing = $this->user('billing');
        $this->patient = Patient::query()->create(['unit_id' => $this->unitId, 'registration_number' => 'SUS-001', 'full_name' => 'Paciente SUS', 'cpf' => '99999999991', 'birth_date' => '1980-01-01', 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true]);
    }

    public function test_complete_sus_flow_dashboard_audit_rbac_and_multiunit(): void
    {
        Storage::fake('local');
        $cs = app(SusCompetencyService::class);
        $c = $cs->open(['unit_id' => $this->unitId, 'month' => now()->month, 'year' => now()->year], $this->billing);
        $a = app(SusApacService::class)->create($this->patient, ['competency_id' => $c->id, 'procedure_code' => '0305010107', 'procedure_name' => 'Sessão HD', 'start_date' => today()->startOfMonth(), 'end_date' => today()->endOfMonth(), 'approved_sessions' => 13], $this->billing);
        $session = $this->hdSession();
        $item = app(SusApacService::class)->linkSession($a, $session, 250);
        $this->assertSame($session->id, $item->hemodialysis_session_id);
        $bpa = app(SusBpaService::class)->generate($c, $this->billing);
        $this->assertSame(1, $bpa->items->count());
        $billing = app(SusBillingService::class)->generate($c, SusBillingType::Apac, $this->billing);
        app(SusBillingService::class)->validate($billing, $this->billing);
        $path = app(SusBillingService::class)->export($billing->refresh(), $this->billing);
        Storage::disk('local')->assertExists($path);
        $this->assertSame(1, app(SusDashboardService::class)->metrics($this->unitId)['billed_sessions']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'sus.billing_exported']);
        $gloss = app(SusGlossService::class)->detect($billing->items()->first(), SusGlossType::Other, SusGlossSeverity::Low, 'Revisão controlada');
        app(SusGlossService::class)->resolve($gloss, $this->billing, 'Conferido');
        $this->assertDatabaseHas('sus_glosses', ['id' => $gloss->id, 'status' => 'resolved']);
        $auditor = $this->user('auditor');
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->get(route('sus.dashboard'))->assertOk();
        $operator = $this->user('operator');
        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])->post(route('sus.billings.generate'), ['competency_id' => $c->id, 'billing_type' => 'apac'])->assertForbidden();
        $other = DB::table('units')->insertGetId(['name' => 'Outra SUS', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $otherCompetency = SusCompetency::query()->create(['unit_id' => $other, 'month' => 1, 'year' => 2026, 'reference' => '2026-01', 'status' => 'open', 'opened_at' => now()]);
        $this->actingAs($this->billing)->withSession(['current_unit_id' => $this->unitId])->get(route('sus.competencies.index'))->assertDontSee('2026-01');
        $this->get(route('sus.competencies.show', $otherCompetency))->assertForbidden();
    }

    public function test_completed_session_observer_links_valid_apac_automatically(): void
    {
        $c = app(SusCompetencyService::class)->open(['unit_id' => $this->unitId, 'month' => now()->month, 'year' => now()->year], $this->billing);
        $a = app(SusApacService::class)->create($this->patient, ['competency_id' => $c->id, 'procedure_code' => '0305010107', 'procedure_name' => 'Sessão HD', 'start_date' => today(), 'approved_sessions' => 1], $this->billing);
        $session = $this->hdSession(HemodialysisSessionStatus::Scheduled);
        $session->update(['status' => HemodialysisSessionStatus::Completed->value, 'ended_at' => now()]);
        $this->assertDatabaseHas('sus_apac_items', ['apac_id' => $a->id, 'hemodialysis_session_id' => $session->id]);
    }

    public function test_closed_competency_rejects_new_production(): void
    {
        $cs = app(SusCompetencyService::class);
        $c = $cs->open(['unit_id' => $this->unitId, 'month' => now()->month, 'year' => now()->year], $this->billing);
        $a = app(SusApacService::class)->create($this->patient, ['competency_id' => $c->id, 'procedure_code' => '0305010107', 'procedure_name' => 'Sessão HD', 'start_date' => today(), 'approved_sessions' => 1], $this->billing);
        $cs->close($c, $this->billing);
        $this->expectException(ValidationException::class);
        app(SusApacService::class)->linkSession($a, $this->hdSession());
    }

    private function hdSession(HemodialysisSessionStatus $status = HemodialysisSessionStatus::Completed): HemodialysisSession
    {
        return HemodialysisSession::query()->create(['unit_id' => $this->unitId, 'patient_id' => $this->patient->id, 'session_number' => 'HD-SUS-'.uniqid(), 'session_date' => today(), 'shift' => HemodialysisSessionShift::Morning->value, 'status' => $status->value, 'session_type' => HemodialysisSessionType::Routine->value, 'ended_at' => $status === HemodialysisSessionStatus::Completed ? now() : null]);
    }

    private function user(string $role): User
    {
        $u = User::factory()->create(['role' => $role, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $r = Role::query()->where('name', $role)->firstOrFail();
        $u->syncRoles([$r->name]);
        $u->legacyRoles()->syncWithoutDetaching([$r->id]);

        return $u->refresh();
    }
}
