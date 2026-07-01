<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Administration\Services\ProfessionalCapabilityService;
use App\Modules\Clinical\Enums\MedicalPrescriptionStatus;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Pharmacy\Services\PharmacyPrescriptionReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrescriptionFinalizeService
{
    public function __construct(private readonly PrescriptionSummaryService $summary, private readonly MedicalPrescriptionService $service, private readonly NotificationService $notifications, private readonly ProfessionalCapabilityService $professionals) {}

    public function finalize(MedicalPrescription $prescription, User $actor, ?Request $request = null): MedicalPrescription
    {
        if ($prescription->status !== MedicalPrescriptionStatus::Draft->value) {
            throw ValidationException::withMessages(['status' => 'Somente rascunhos podem ser finalizados.']);
        }
        if (! $prescription->items()->exists()) {
            throw ValidationException::withMessages(['items' => 'Inclua pelo menos um item antes de finalizar.']);
        }
        if ($actor->healthcareProfessional) {
            $this->professionals->ensureCanPrescribe($actor, (int) $prescription->unit_id);
        }

        return DB::transaction(function () use ($prescription, $actor, $request): MedicalPrescription {
            $entry = MedicalRecordEntry::query()->create(['unit_id' => $prescription->unit_id, 'patient_id' => $prescription->patient_id, 'medical_record_id' => $prescription->medical_record_id, 'episode_id' => $prescription->episode_id, 'category' => 'medical', 'entry_type' => 'prescription_preparation', 'title' => $prescription->title ?: 'Prescrição médica', 'content' => $this->summary->content($prescription), 'status' => 'finalized', 'is_signed' => false, 'recorded_at' => now(), 'metadata' => ['prescription_id' => $prescription->id, 'prescription_number' => $prescription->prescription_number], 'created_by' => $actor->id, 'updated_by' => $actor->id]);
            $alerts = $this->summary->alertSummary($prescription);
            $prescription->forceFill(['medical_record_entry_id' => $entry->id, 'status' => MedicalPrescriptionStatus::Finalized->value, 'finalized_at' => now(), 'finalized_by' => $actor->id, 'has_alert' => filled($alerts), 'alert_summary' => $alerts, 'updated_by' => $actor->id])->save();
            $this->service->audit('medical_prescriptions.finalized', $prescription, [], $this->service->safe($prescription), $request);
            $this->service->timelineEvent($prescription, 'Prescrição médica finalizada', $prescription->has_alert ? 'warning' : 'info', $actor, $request);
            app(PharmacyPrescriptionReviewService::class)->createForPrescription($prescription->refresh(), $actor, $request);
            if ($prescription->is_important || $prescription->has_alert) {
                $this->notifications->notifyPermission('medical_prescriptions.view', ['title' => $prescription->has_alert ? 'Prescrição com alerta clínico' : 'Prescrição importante', 'message' => $prescription->patient->display_name, 'category' => 'clinical', 'severity' => $prescription->has_alert ? 'warning' : 'info', 'unit_id' => $prescription->unit_id, 'metadata' => $this->service->meta($prescription), 'action_url' => route('clinical.patients.medical-record.prescriptions.show', [$prescription->patient_id, $prescription])]);
            }

            return $prescription->refresh();
        });
    }
}
