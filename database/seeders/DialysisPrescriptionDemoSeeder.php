<?php

namespace Database\Seeders;

use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\DialysisPrescriptionAnticoagulationType;
use App\Modules\Dialysis\Enums\DialysisPrescriptionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisPrescription;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DialysisPrescriptionDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DialysisMachineSeeder::class);
        $unit = $this->unit();
        if (! $unit) {
            return;
        }

        $patient = Patient::query()->firstOrCreate(
            ['unit_id' => $unit->id, 'registration_number' => 'HD-PRESC-001'],
            ['uuid' => (string) Str::uuid(), 'full_name' => 'Paciente HD Demonstração', 'birth_date' => now()->subYears(54)->toDateString(), 'gender' => PatientGender::Male->value, 'cpf' => '90000000001', 'status' => PatientStatus::Active->value, 'active' => true, 'is_active' => true, 'lgpd_consent' => true]
        );

        $current = DialysisPrescription::query()->updateOrCreate(
            ['patient_id' => $patient->id, 'prescription_number' => 'DP-DEMO-001'],
            $this->payload($unit->id, $patient->id) + ['uuid' => (string) Str::uuid(), 'status' => DialysisPrescriptionStatus::Active->value, 'version' => 1, 'is_current' => true, 'finalized_at' => now(), 'valid_from' => today()->subMonth(), 'valid_until' => today()->addMonths(2)]
        );

        DialysisPrescription::query()->updateOrCreate(
            ['patient_id' => $patient->id, 'prescription_number' => 'DP-DEMO-EXP'],
            $this->payload($unit->id, $patient->id) + ['uuid' => (string) Str::uuid(), 'status' => DialysisPrescriptionStatus::Expired->value, 'version' => 1, 'is_current' => false, 'valid_from' => today()->subMonths(4), 'valid_until' => today()->subDay()]
        );

        $station = DialysisStation::query()->where('unit_id', $unit->id)->where('available', true)->first();
        $machine = DialysisMachine::query()->where('unit_id', $unit->id)->where('available', true)->first();
        if ($station && $machine) {
            $session = HemodialysisSession::query()->firstOrCreate(
                ['unit_id' => $unit->id, 'session_number' => 'HD-DEMO-PRESC'],
                ['uuid' => (string) Str::uuid(), 'patient_id' => $patient->id, 'sector_id' => $station->sector_id, 'room_id' => $station->room_id, 'station_id' => $station->id, 'machine_id' => $machine->id, 'session_date' => today(), 'shift' => HemodialysisSessionShift::Morning->value, 'status' => HemodialysisSessionStatus::Scheduled->value, 'session_type' => HemodialysisSessionType::Routine->value, 'scheduled_start_at' => now()->setTime(8, 0), 'scheduled_end_at' => now()->setTime(12, 0), 'dry_weight' => 70.5, 'target_ultrafiltration' => 2500]
            );
            $session->sessionPrescription()->updateOrCreate(
                ['hemodialysis_session_id' => $session->id],
                ['uuid' => (string) Str::uuid(), 'unit_id' => $unit->id, 'patient_id' => $patient->id, 'dialysis_prescription_id' => $current->id, 'applied_at' => now(), 'status' => 'applied', 'prescription_snapshot' => $current->snapshot(), 'has_overrides' => false]
            );
        }
    }

    private function payload(int $unitId, int $patientId): array
    {
        return ['unit_id' => $unitId, 'patient_id' => $patientId, 'title' => 'Prescrição padrão HD', 'prescribed_at' => now(), 'session_duration_minutes' => 240, 'sessions_per_week' => 3, 'dry_weight' => 70.5, 'target_ultrafiltration' => 2500, 'blood_flow_rate' => 300, 'dialysate_flow_rate' => 500, 'dialyzer' => 'High flux 1.8', 'dialyzer_surface_area' => 1.8, 'sodium' => 138, 'potassium' => 2, 'calcium' => 3, 'bicarbonate' => 32, 'dialysate_temperature' => 36.5, 'anticoagulation_type' => DialysisPrescriptionAnticoagulationType::UnfractionatedHeparin->value, 'heparin_initial_dose' => 2000, 'heparin_maintenance_dose' => 500, 'heparin_stop_before_end_minutes' => 30, 'nursing_instructions' => 'Monitorar PA e sinais de hipotensão.', 'medical_instructions' => 'Manter prescrição vigente salvo intercorrência.'];
    }

    private function unit(): ?Unit
    {
        $active = Schema::hasColumn('units', 'active') ? 'active' : (Schema::hasColumn('units', 'is_active') ? 'is_active' : null);
        $query = Unit::query();

        return $active ? $query->where($active, true)->first() : $query->first();
    }
}
