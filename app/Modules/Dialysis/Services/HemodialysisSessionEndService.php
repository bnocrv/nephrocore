<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingChecklists\Services\NursingChecklistAutomationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HemodialysisSessionEndService
{
    public function __construct(private readonly HemodialysisSessionService $sessions, private readonly NotificationService $notifications, private readonly NursingChecklistAutomationService $checklists) {}

    public function end(HemodialysisSession $session, array $data, User $actor, ?Request $request = null): HemodialysisSession
    {
        if ($session->status !== HemodialysisSessionStatus::InProgress->value) {
            throw ValidationException::withMessages(['status' => 'Apenas sessões em andamento podem ser encerradas.']);
        }

        return DB::transaction(function () use ($session, $data, $actor, $request): HemodialysisSession {
            $this->checklists->requireCompletedForEnd($session);
            $postWeight = $data['post_weight'] ?? $session->post_weight;
            $preWeight = $data['pre_weight'] ?? $session->pre_weight;
            $dryWeight = $data['dry_weight'] ?? $session->dry_weight;
            $data['weight_gain'] = $preWeight && $dryWeight ? round((float) $preWeight - (float) $dryWeight, 2) : ($session->weight_gain ?: null);
            $data['achieved_ultrafiltration'] = $data['achieved_ultrafiltration'] ?? ($preWeight && $postWeight ? round(((float) $preWeight - (float) $postWeight) * 1000, 2) : $session->achieved_ultrafiltration);
            $session->forceFill($data + ['status' => HemodialysisSessionStatus::Completed->value, 'ended_at' => $data['ended_at'] ?? now(), 'ended_by' => $actor->id, 'updated_by' => $actor->id])->save();
            $this->releaseResources($session, $actor, $request);
            $this->createMedicalRecordEntry($session, $actor);
            $this->sessions->audit('hemodialysis_session.ended', $session, [], $request);
            $this->sessions->timelineEvent($session, 'Sessão HD encerrada', $session->has_critical_event ? 'critical' : 'info', $actor, $request);
            if ($session->has_critical_event) {
                $this->notifications->notifyPermission('hemodialysis_sessions.view', ['title' => 'Sessão HD encerrada com evento crítico', 'message' => $session->patient->display_name, 'category' => 'dialysis', 'severity' => 'critical', 'unit_id' => $session->unit_id, 'metadata' => $this->sessions->meta($session)]);
            }

            return $session->refresh();
        });
    }

    public function releaseResources(HemodialysisSession $session, User $actor, ?Request $request = null): void
    {
        $session->loadMissing(['station', 'machine']);
        if ($session->station) {
            $session->station->forceFill(['status' => DialysisStationStatus::Available->value, 'available' => true, 'updated_by' => $actor->id])->save();
        }
        if ($session->machine && ! $session->machine->blocked && ! in_array($session->machine->status, [DialysisMachineStatus::Maintenance->value, DialysisMachineStatus::Calibration->value, DialysisMachineStatus::Blocked->value], true)) {
            $session->machine->forceFill(['status' => DialysisMachineStatus::Available->value, 'available' => true, 'updated_by' => $actor->id])->save();
        }
    }

    private function createMedicalRecordEntry(HemodialysisSession $session, User $actor): MedicalRecordEntry
    {
        $criticalAlerts = method_exists($session, 'monitoringAlerts') ? $session->monitoringAlerts()->critical()->count() : 0;
        $criticalMeasurements = $session->measurements()->where('is_critical', true)->count();
        $deviations = $session->measurements()->where('prescription_deviation', true)->count();

        return MedicalRecordEntry::query()->create(['unit_id' => $session->unit_id, 'patient_id' => $session->patient_id, 'medical_record_id' => $session->medical_record_id, 'episode_id' => $session->episode_id, 'category' => $session->has_incident ? 'medical' : 'nursing', 'entry_type' => $session->has_incident ? 'clinical_note' : 'dialysis_preparation', 'title' => 'Resumo da sessão de hemodiálise', 'content' => "Sessão {$session->session_number} {$session->display_status}. UF atingida: ".($session->achieved_ultrafiltration ?? '-').' ml. Intercorrências: '.($session->incidents()->count()).". Alertas críticos: {$criticalAlerts}. Medições críticas: {$criticalMeasurements}. Desvios de prescrição: {$deviations}.", 'status' => 'finalized', 'is_signed' => false, 'recorded_at' => now(), 'metadata' => $this->sessions->meta($session) + ['duration_minutes' => $session->duration_in_minutes, 'uf_achievement_percent' => $session->uf_achievement_percent, 'critical_monitoring_alerts' => $criticalAlerts, 'critical_measurements' => $criticalMeasurements, 'prescription_deviations' => $deviations], 'created_by' => $actor->id, 'updated_by' => $actor->id]);
    }
}
