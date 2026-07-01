<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Dialysis\Enums\MonitoringDataSource;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class HemodialysisSimulatedDataService
{
    public function __construct(private readonly HemodialysisMonitoringService $monitoring) {}

    public function generate(HemodialysisSession $session, User $actor, ?Request $request = null, bool $critical = false)
    {
        if (! app()->environment('local', 'testing') && ! config('nephrocore.monitoring.allow_simulation', false)) {
            throw ValidationException::withMessages(['simulation' => 'Simulação permitida apenas em ambiente local.']);
        }

        $data = ['source' => MonitoringDataSource::Simulated->value, 'systolic_bp' => $critical ? 82 : random_int(105, 145), 'diastolic_bp' => $critical ? 58 : random_int(65, 90), 'heart_rate' => $critical ? 126 : random_int(68, 96), 'temperature' => $critical ? 38.6 : 36.5, 'glucose' => random_int(85, 180), 'blood_flow_rate' => 300, 'dialysate_flow_rate' => 500, 'venous_pressure' => random_int(80, 160), 'arterial_pressure' => random_int(-180, -80), 'transmembrane_pressure' => random_int(60, 140), 'conductivity' => 13.8, 'ultrafiltration_volume' => random_int(300, 1800), 'notes' => 'Dado simulado para ambiente local.'];

        return $this->monitoring->recordMeasurement($session, $data, $actor, $request);
    }
}
