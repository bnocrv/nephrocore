<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Services\HemodialysisMonitoringService;
use Illuminate\Database\Seeder;

class HemodialysisMonitoringDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DialysisPrescriptionDemoSeeder::class);
        $user = User::query()->where('role', 'master')->first() ?: User::query()->first();
        $session = HemodialysisSession::query()->with(['station', 'machine'])->latest('id')->first();
        if (! $user || ! $session) {
            return;
        }

        session(['current_unit_id' => $session->unit_id]);
        $session->forceFill(['status' => HemodialysisSessionStatus::InProgress->value, 'started_at' => now()->subHour()])->save();
        $session->station?->forceFill(['status' => DialysisStationStatus::Occupied->value, 'available' => false])->save();
        $session->machine?->forceFill(['status' => DialysisMachineStatus::InUse->value, 'available' => false])->save();

        $service = app(HemodialysisMonitoringService::class);
        $service->recordMeasurement($session->refresh(), ['source' => 'simulated', 'systolic_bp' => 124, 'diastolic_bp' => 78, 'heart_rate' => 82, 'temperature' => 36.6, 'glucose' => 132, 'blood_flow_rate' => 300, 'dialysate_flow_rate' => 500, 'ultrafiltration_volume' => 800], $user);
        $service->recordMeasurement($session->refresh(), ['source' => 'simulated', 'systolic_bp' => 186, 'diastolic_bp' => 96, 'heart_rate' => 88, 'temperature' => 37.9, 'blood_flow_rate' => 300, 'dialysate_flow_rate' => 500, 'ultrafiltration_volume' => 1200], $user);
        $service->recordMeasurement($session->refresh(), ['source' => 'simulated', 'systolic_bp' => 84, 'diastolic_bp' => 55, 'heart_rate' => 124, 'temperature' => 38.6, 'blood_flow_rate' => 240, 'dialysate_flow_rate' => 500, 'alarm_code' => 'SIM-CRIT', 'alarm_message' => 'Cenário crítico simulado controlado', 'ultrafiltration_volume' => 1600], $user);
    }
}
