<?php

namespace Tests\Feature\Clinical;

use App\Models\Audit\AuditLog;
use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Clinical\Services\PatientRegistrationService;
use App\Modules\Clinical\Services\PatientTimelineQueryService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdvancedPatientTimelineTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade Timeline Avançada', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_advanced_timeline_filters_grouping_and_dashboard(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();
        $this->event($patient, ['title' => 'Resultado crítico de potássio', 'severity' => 'critical', 'event_type' => 'alert', 'source_label' => 'Exames', 'requires_attention' => true]);
        $this->event($patient, ['title' => 'Prescrição revisada', 'severity' => 'info', 'source_label' => 'Prescrição']);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.timeline.index', [$patient, 'critical' => 1, 'group_by' => 'source', 'mode' => 'detailed']))
            ->assertOk()
            ->assertSee('Linha do tempo clínica avançada')
            ->assertSee('Resultado crítico de potássio')
            ->assertDontSee('Prescrição revisada')
            ->assertSee('Críticos');

        $grouped = app(PatientTimelineQueryService::class)->grouped(
            PatientTimelineEvent::query()->where('patient_id', $patient->id)->get(),
            'source'
        );
        $this->assertTrue($grouped->has('Exames'));

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Críticos 24h')
            ->assertSee('Timeline em atenção');

        $this->assertDatabaseHas('audit_logs', ['event' => 'patient_timeline.advanced_viewed']);
    }

    public function test_review_attention_and_notifications_are_audited(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();
        $event = $this->event($patient, ['title' => 'Evento sem revisão']);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('clinical.patients.timeline.require-attention', [$patient, $event]), ['attention_reason' => 'Validar conduta'])
            ->assertRedirect();

        $this->assertTrue($event->refresh()->requires_attention);
        $this->assertDatabaseHas('audit_logs', ['event' => 'patient_timeline.attention_required']);
        $this->assertTrue($doctor->notifications()->where('data->title', 'Evento exige atenção clínica')->exists());

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('clinical.patients.timeline.mark-reviewed', [$patient, $event]))
            ->assertRedirect();

        $event->refresh();
        $this->assertNotNull($event->reviewed_at);
        $this->assertFalse($event->requires_attention);
        $this->assertDatabaseHas('audit_logs', ['event' => 'patient_timeline.reviewed']);
    }

    public function test_patient_visibility_portal_and_confidential_protection(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();
        $event = $this->event($patient, ['title' => 'Orientação liberada', 'summary' => 'Texto técnico', 'patient_friendly_summary' => 'Texto simples para o paciente']);
        $confidential = $this->event($patient, ['title' => 'Evento confidencial', 'visibility' => 'confidential']);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('clinical.patients.timeline.make-patient-visible', [$patient, $event]))
            ->assertRedirect();

        $this->assertTrue($event->refresh()->is_patient_visible);
        $this->assertDatabaseHas('audit_logs', ['event' => 'patient_timeline.patient_visible_enabled']);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('clinical.patients.timeline.make-patient-visible', [$patient, $confidential]))
            ->assertStatus(422);

        $account = PatientPortalAccount::query()->create([
            'uuid' => (string) Str::uuid(),
            'patient_id' => $patient->id,
            'unit_id' => $this->unitId,
            'email' => 'portal-timeline@example.test',
            'password' => Hash::make('secret-password'),
            'active' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($account, 'patient')
            ->get(route('patient-portal.timeline.index'))
            ->assertOk()
            ->assertSee('Orientação liberada')
            ->assertSee('Texto simples para o paciente')
            ->assertDontSee('Evento confidencial');
    }

    public function test_export_print_rbac_and_multiunit(): void
    {
        $auditor = $this->userWithRole('auditor');
        $operator = $this->userWithRole('operator');
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();
        $event = $this->event($patient, ['title' => 'Evento exportável']);
        $otherUnit = DB::table('units')->insertGetId(['name' => 'Outra Unidade Timeline Avançada', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.timeline.export', $patient))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.timeline.print', $patient))
            ->assertOk()
            ->assertSee('Timeline clínica');

        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('clinical.patients.timeline.mark-reviewed', [$patient, $event]))
            ->assertForbidden();

        $this->actingAs($doctor)->withSession(['current_unit_id' => $otherUnit])
            ->get(route('clinical.patients.timeline.index', $patient))
            ->assertForbidden();

        $this->assertTrue(AuditLog::query()->whereIn('event', ['patient_timeline.exported', 'patient_timeline.printed'])->count() >= 2);
    }

    private function event(Patient $patient, array $overrides = []): PatientTimelineEvent
    {
        return PatientTimelineEvent::query()->create(array_merge([
            'unit_id' => $patient->unit_id,
            'patient_id' => $patient->id,
            'event_type' => 'observation',
            'category' => 'clinical',
            'title' => 'Evento timeline',
            'summary' => 'Resumo assistencial.',
            'severity' => 'info',
            'visibility' => 'normal',
            'is_clinically_relevant' => true,
            'event_occurred_at' => now(),
            'recorded_at' => now(),
        ], $overrides));
    }

    private function patient(): Patient
    {
        $registration = app(PatientRegistrationService::class)->generate($this->unitId);

        return Patient::query()->create([
            'unit_id' => $this->unitId,
            'registration_number' => $registration,
            'medical_record_number' => $registration,
            'full_name' => 'Paciente Timeline Avançada',
            'name' => 'Paciente Timeline Avançada',
            'birth_date' => '1984-03-12',
            'gender' => 'female',
            'status' => 'active',
            'active' => true,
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
}
