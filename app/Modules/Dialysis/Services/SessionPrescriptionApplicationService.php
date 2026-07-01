<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\DialysisPrescriptionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\SessionPrescriptionStatus;
use App\Modules\Dialysis\Models\DialysisPrescription;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionPrescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SessionPrescriptionApplicationService
{
    public function __construct(private readonly DialysisPrescriptionService $prescriptions, private readonly NotificationService $notifications) {}

    public function apply(HemodialysisSession $session, ?DialysisPrescription $prescription, User $actor, ?Request $request = null): HemodialysisSessionPrescription
    {
        $prescription ??= DialysisPrescription::query()->where('patient_id', $session->patient_id)->current()->active()->first();
        if (! $prescription) {
            $this->notifications->notifyPermission('hemodialysis_sessions.start', ['title' => 'Sessão sem prescrição dialítica atual', 'message' => $session->patient->display_name, 'category' => 'dialysis', 'severity' => 'warning', 'unit_id' => $session->unit_id, 'metadata' => $this->prescriptions->meta(new DialysisPrescription(['patient_id' => $session->patient_id, 'unit_id' => $session->unit_id])) + ['session_id' => $session->id]]);
            throw ValidationException::withMessages(['dialysis_prescription_id' => 'Paciente não possui prescrição dialítica atual.']);
        }

        return $this->storeApplication($session, $prescription, [], $actor, $request);
    }

    public function override(HemodialysisSession $session, DialysisPrescription $prescription, array $overrideData, string $reason, User $actor, ?Request $request = null): HemodialysisSessionPrescription
    {
        if (blank($reason)) {
            throw ValidationException::withMessages(['override_reason' => 'Override exige justificativa.']);
        }

        return $this->storeApplication($session, $prescription, $overrideData, $actor, $request, $reason);
    }

    private function storeApplication(HemodialysisSession $session, DialysisPrescription $prescription, array $overrideData, User $actor, ?Request $request = null, ?string $reason = null): HemodialysisSessionPrescription
    {
        if (! in_array($session->status, [HemodialysisSessionStatus::Waiting->value, HemodialysisSessionStatus::InProgress->value, HemodialysisSessionStatus::Scheduled->value], true)) {
            throw ValidationException::withMessages(['status' => 'Prescrição só pode ser aplicada em sessão programada, aguardando ou em andamento.']);
        }
        if ($prescription->patient_id !== $session->patient_id || $prescription->status !== DialysisPrescriptionStatus::Active->value) {
            throw ValidationException::withMessages(['dialysis_prescription_id' => 'Prescrição precisa estar ativa e pertencer ao paciente da sessão.']);
        }

        return DB::transaction(function () use ($session, $prescription, $overrideData, $actor, $request, $reason): HemodialysisSessionPrescription {
            $hasOverrides = $overrideData !== [];
            $application = HemodialysisSessionPrescription::query()->updateOrCreate(
                ['hemodialysis_session_id' => $session->id],
                ['uuid' => (string) Str::uuid(), 'unit_id' => $session->unit_id, 'patient_id' => $session->patient_id, 'dialysis_prescription_id' => $prescription->id, 'applied_at' => now(), 'applied_by' => $actor->id, 'status' => $hasOverrides ? SessionPrescriptionStatus::Overridden->value : SessionPrescriptionStatus::Applied->value, 'prescription_snapshot' => $prescription->snapshot(), 'has_overrides' => $hasOverrides, 'override_reason' => $reason, 'override_data' => $overrideData ?: null, 'created_by' => $actor->id]
            );
            $event = $hasOverrides ? 'session_prescription.overridden' : 'session_prescription.applied';
            $this->prescriptions->audit($event, $prescription, [], $request);
            $this->prescriptions->timelineEvent($prescription, $hasOverrides ? 'Override de prescrição aplicado à sessão HD' : 'Prescrição dialítica aplicada à sessão HD', $hasOverrides ? 'warning' : 'info', $actor, $request);
            if ($hasOverrides) {
                $this->notifications->notifyPermission('dialysis_prescriptions.finalize', ['title' => 'Override de prescrição dialítica realizado', 'message' => $session->patient->display_name.' · '.$reason, 'category' => 'dialysis', 'severity' => 'warning', 'unit_id' => $session->unit_id, 'metadata' => $this->prescriptions->meta($prescription) + ['session_id' => $session->id, 'has_overrides' => true]]);
            }

            return $application->refresh();
        });
    }
}
