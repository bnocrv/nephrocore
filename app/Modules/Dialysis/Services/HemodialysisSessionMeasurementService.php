<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionMeasurement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HemodialysisSessionMeasurementService
{
    public function __construct(private readonly HemodialysisSessionService $sessions, private readonly NotificationService $notifications) {}

    public function create(HemodialysisSession $session, array $data, User $actor, ?Request $request = null): HemodialysisSessionMeasurement
    {
        if ($session->status !== HemodialysisSessionStatus::InProgress->value) {
            throw ValidationException::withMessages(['status' => 'Sessão encerrada não aceita novas medições.']);
        }

        return DB::transaction(function () use ($session, $data, $actor, $request): HemodialysisSessionMeasurement {
            [$critical, $reason] = $this->critical($data);
            $measurement = HemodialysisSessionMeasurement::query()->create($data + ['unit_id' => $session->unit_id, 'patient_id' => $session->patient_id, 'hemodialysis_session_id' => $session->id, 'measured_at' => $data['measured_at'] ?? now(), 'minutes_elapsed' => $session->started_at ? (int) $session->started_at->diffInMinutes($data['measured_at'] ?? now()) : null, 'is_critical' => $critical, 'critical_reason' => $data['critical_reason'] ?? $reason, 'created_by' => $actor->id]);
            if ($critical) {
                $session->forceFill(['has_critical_event' => true, 'requires_medical_review' => true, 'updated_by' => $actor->id])->save();
                $this->sessions->timelineEvent($session, 'Medição crítica em sessão HD', 'critical', $actor, $request);
                $this->notifications->notifyPermission('hemodialysis_incidents.review', ['title' => 'Medição crítica em sessão HD', 'message' => $session->patient->display_name.' - '.$measurement->critical_reason, 'category' => 'dialysis', 'severity' => 'critical', 'unit_id' => $session->unit_id, 'metadata' => $this->sessions->meta($session)]);
            }
            $this->sessions->audit('hemodialysis_measurement.created', $session, [], $request);

            return $measurement->refresh();
        });
    }

    private function critical(array $data): array
    {
        if (($data['systolic_bp'] ?? 120) < 80) {
            return [true, 'PA sistólica baixa'];
        }
        if (($data['systolic_bp'] ?? 120) > 200) {
            return [true, 'PA sistólica elevada'];
        }
        if (($data['heart_rate'] ?? 80) < 45 || ($data['heart_rate'] ?? 80) > 130) {
            return [true, 'Frequência cardíaca crítica'];
        }
        if (($data['temperature'] ?? 36.5) >= 38.5) {
            return [true, 'Febre durante sessão'];
        }

        return [false, null];
    }
}
