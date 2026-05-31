<?php

namespace Tests\Feature\Clinical;

use App\Models\Audit\AuditLog;
use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Clinical\Services\PatientRegistrationService;
use App\Modules\Clinical\Services\PatientService;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PatientTimelineTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionsSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade Timeline', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_manual_event_can_be_created_and_filtered(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('clinical.patients.timeline.store', $patient), $this->payload(['title' => 'Observação vascular importante', 'severity' => 'warning']))
            ->assertRedirect();

        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $patient->id, 'title' => 'Observação vascular importante']);
        $this->assertTrue(AuditLog::query()->where('event', 'patient_timeline.created')->exists());

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.timeline.index', [$patient, 'search' => 'vascular', 'severity' => 'warning']))
            ->assertOk()
            ->assertSee('Observação vascular importante');
    }

    public function test_automatic_timeline_event_is_created_by_patient_service(): void
    {
        $doctor = $this->userWithRole('doctor');

        $patient = app(PatientService::class)->create([
            'unit_id' => $this->unitId,
            'full_name' => 'Paciente Automático',
            'birth_date' => '1981-01-01',
            'gender' => 'male',
            'status' => 'active',
            'active' => true,
        ], $doctor);

        $this->assertTrue(PatientTimelineEvent::query()->where('patient_id', $patient->id)->where('title', 'Paciente cadastrado')->exists());
    }

    public function test_confidential_rbac_and_audit(): void
    {
        $doctor = $this->userWithRole('doctor');
        $operator = $this->userWithRole('operator');
        $patient = $this->patient();
        $event = PatientTimelineEvent::query()->create($this->eventData($patient, ['visibility' => 'confidential', 'title' => 'Evento confidencial']));

        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.timeline.show', [$patient, $event]))
            ->assertForbidden();

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.timeline.show', [$patient, $event]))
            ->assertOk()
            ->assertSee('Evento confidencial');

        $this->assertTrue(AuditLog::query()->where('event', 'patient_timeline.confidential_viewed')->exists());
    }

    public function test_pin_delete_notification_and_dashboard(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('clinical.patients.timeline.store', $patient), $this->payload(['title' => 'Alerta crítico', 'event_type' => 'alert', 'severity' => 'critical', 'is_important' => true]))
            ->assertRedirect();

        $event = PatientTimelineEvent::query()->where('title', 'Alerta crítico')->firstOrFail();

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('clinical.patients.timeline.pin', [$patient, $event]))
            ->assertRedirect();
        $this->assertTrue($event->refresh()->is_pinned);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Eventos críticos recentes')
            ->assertSee('Atividade da timeline');

        $this->assertTrue($doctor->notifications()->where('data->title', 'Evento crítico no histórico')->exists());
    }

    public function test_multiunit_blocks_other_unit(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();
        $otherUnit = DB::table('units')->insertGetId(['name' => 'Outra Unidade Timeline', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $otherUnit])
            ->get(route('clinical.patients.timeline.index', $patient))
            ->assertForbidden();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'event_type' => 'observation',
            'category' => 'clinical',
            'title' => 'Observação clínica',
            'summary' => 'Resumo assistencial controlado.',
            'description' => 'Descrição sem SOAP completo.',
            'severity' => 'info',
            'visibility' => 'normal',
            'event_occurred_at' => now()->format('Y-m-d\TH:i'),
        ], $overrides);
    }

    private function eventData(Patient $patient, array $overrides = []): array
    {
        return array_merge([
            'unit_id' => $patient->unit_id,
            'patient_id' => $patient->id,
            'event_type' => 'observation',
            'category' => 'clinical',
            'title' => 'Evento',
            'severity' => 'info',
            'visibility' => 'normal',
            'event_occurred_at' => now(),
            'recorded_at' => now(),
        ], $overrides);
    }

    private function patient(): Patient
    {
        $registration = app(PatientRegistrationService::class)->generate($this->unitId);

        return Patient::query()->create([
            'unit_id' => $this->unitId,
            'registration_number' => $registration,
            'medical_record_number' => $registration,
            'full_name' => 'Paciente Timeline',
            'name' => 'Paciente Timeline',
            'birth_date' => '1980-01-01',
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
