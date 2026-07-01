<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\MonitoringAlertLevel;
use App\Modules\Dialysis\Enums\MonitoringDataSource;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionMeasurement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HemodialysisMonitoringService
{
    public function __construct(private readonly HemodialysisMonitoringRuleService $rules, private readonly HemodialysisAlertService $alerts, private readonly HemodialysisLiveSnapshotService $snapshots, private readonly AuditLogger $audit) {}

    public function recordMeasurement(HemodialysisSession $session, array $data, User $actor, ?Request $request = null): HemodialysisSessionMeasurement
    {
        if ($session->status !== HemodialysisSessionStatus::InProgress->value) {
            throw ValidationException::withMessages(['status' => 'Apenas sessões em andamento aceitam monitoramento.']);
        }

        return DB::transaction(function () use ($session, $data, $actor, $request): HemodialysisSessionMeasurement {
            $session->loadMissing('sessionPrescription');
            $evaluated = $this->rules->evaluate($session, $data);
            $critical = collect($evaluated)->contains('alert_level', MonitoringAlertLevel::Critical->value);
            $deviation = $this->rules->hasPrescriptionDeviation($session, $data);
            $measurement = HemodialysisSessionMeasurement::query()->create($data + ['unit_id' => $session->unit_id, 'patient_id' => $session->patient_id, 'hemodialysis_session_id' => $session->id, 'machine_id' => $session->machine_id, 'station_id' => $session->station_id, 'measured_at' => $data['measured_at'] ?? now(), 'minutes_elapsed' => $session->started_at ? (int) $session->started_at->diffInMinutes($data['measured_at'] ?? now()) : null, 'source' => $data['source'] ?? MonitoringDataSource::Manual->value, 'is_machine_generated' => ($data['source'] ?? null) !== MonitoringDataSource::Manual->value, 'is_manually_entered' => ($data['source'] ?? MonitoringDataSource::Manual->value) === MonitoringDataSource::Manual->value, 'is_critical' => $critical, 'critical_reason' => $critical ? collect($evaluated)->firstWhere('alert_level', MonitoringAlertLevel::Critical->value)['title'] : null, 'prescription_deviation' => (bool) $deviation, 'deviation_reason' => $deviation, 'created_by' => $actor->id]);

            foreach ($evaluated as $alert) {
                $this->alerts->create($session, $alert + ['source' => $measurement->source, 'source_payload' => $data], $measurement, $actor, $request);
            }
            $this->snapshots->update($session->refresh(), $measurement);
            $this->audit->success('hemodialysis_monitoring.measurement_recorded', $measurement, ['session_id' => $session->id, 'patient_id' => $session->patient_id, 'unit_id' => $session->unit_id, 'machine_id' => $session->machine_id, 'station_id' => $session->station_id, 'source' => $measurement->source], $request);

            return $measurement->refresh();
        });
    }
}
