<?php

namespace Tests\Feature\ClinicalProtocols;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolExecutionStatus;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocol;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocolExecution;
use App\Modules\ClinicalProtocols\Services\ClinicalProtocolApprovalService;
use Database\Seeders\ClinicalProtocolSeeder;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClinicalProtocolApprovalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_doctor_approves_and_rejects_with_audit(): void
    {
        $this->seed(SecuritySeeder::class);
        $this->seed(ClinicalProtocolSeeder::class);
        $doctor = $this->userWithRole('doctor');
        $unitId = DB::table('units')->insertGetId($this->unitData('Protocolos Aprovação'));
        $patient = Patient::query()->create(['unit_id' => $unitId, 'full_name' => 'Paciente Aprovação', 'registration_number' => 'CPA-'.uniqid(), 'birth_date' => now()->subYears(50), 'gender' => PatientGender::Male->value, 'status' => PatientStatus::Active->value, 'active' => true, 'lgpd_consent' => true]);
        $protocol = ClinicalProtocol::query()->firstOrFail();
        $execution = ClinicalProtocolExecution::query()->create([
            'unit_id' => $unitId,
            'protocol_id' => $protocol->id,
            'patient_id' => $patient->id,
            'triggered_at' => now(),
            'status' => ClinicalProtocolExecutionStatus::PendingApproval->value,
            'recommendation' => 'Recomendação assistida.',
        ]);

        app(ClinicalProtocolApprovalService::class)->approve($execution, $doctor, 'Conduta validada.');
        $this->assertDatabaseHas('clinical_protocol_executions', ['id' => $execution->id, 'status' => ClinicalProtocolExecutionStatus::Approved->value, 'approved_by' => $doctor->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'clinical_protocols.recommendation_approved']);

        app(ClinicalProtocolApprovalService::class)->reject($execution->refresh(), $doctor, 'Reavaliar em consulta.');
        $this->assertDatabaseHas('clinical_protocol_executions', ['id' => $execution->id, 'status' => ClinicalProtocolExecutionStatus::Rejected->value]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'clinical_protocols.recommendation_rejected']);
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
            $data['code'] = 'U'.random_int(1000, 9999);
        }
        if (Schema::hasColumn('units', 'document')) {
            $data['document'] = (string) random_int(10000000000000, 99999999999999);
        }
        if (Schema::hasColumn('units', 'organization_id')) {
            $data['organization_id'] = DB::table('organizations')->insertGetId(['uuid' => (string) Str::uuid(), 'legal_name' => $name, 'trade_name' => $name, 'document' => (string) random_int(10000000000000, 99999999999999), 'created_at' => now(), 'updated_at' => now()]);
        }
        if (Schema::hasColumn('units', 'clinic_id')) {
            $data['clinic_id'] = DB::table('clinics')->insertGetId(['uuid' => (string) Str::uuid(), 'organization_id' => $data['organization_id'], 'legal_name' => $name, 'trade_name' => $name, 'document' => (string) random_int(10000000000000, 99999999999999), 'created_at' => now(), 'updated_at' => now()]);
        }
        if (Schema::hasColumn('units', 'active')) {
            $data['active'] = true;
        }

        return $data;
    }
}
