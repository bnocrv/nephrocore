<?php

namespace App\Modules\Pharmacy\Services;

use App\Models\User;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Pharmacy\Enums\PharmacyDispensationStatus;
use App\Modules\Pharmacy\Enums\PharmacyDispensationType;
use App\Modules\Pharmacy\Models\PharmacyDispensation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacyDispensationService
{
    public function __construct(private readonly PharmacyDispensationItemService $items, private readonly AuditLogger $audit, private readonly NotificationService $notifications, private readonly PatientTimelineService $timeline) {}

    public function create(array $data, User $actor, ?Request $request = null): PharmacyDispensation
    {
        return DB::transaction(function () use ($data, $actor, $request) {
            if (! empty($data['prescription_id'])) {
                $this->assertPrescriptionApproved((int) $data['prescription_id']);
            }$items = $data['items'] ?? [];
            unset($data['items']);
            $d = PharmacyDispensation::query()->create($data + ['unit_id' => $data['unit_id'] ?? session('current_unit_id'), 'dispensation_number' => $data['dispensation_number'] ?? $this->nextNumber((int) ($data['unit_id'] ?? session('current_unit_id'))), 'status' => PharmacyDispensationStatus::Requested->value, 'dispensation_type' => $data['dispensation_type'] ?? PharmacyDispensationType::Prescription->value, 'requested_at' => now(), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
            foreach ($items as $item) {
                $this->items->add($d, $item, $actor, $request);
            }$this->audit->info('pharmacy.dispensation_created', $d, $this->meta($d), $request);

            return $d->refresh();
        });
    }

    public function separate(PharmacyDispensation $d, User $actor, ?Request $request = null): PharmacyDispensation
    {
        foreach ($d->items as $item) {
            $this->items->separate($item, $item->batch_id, $actor, $request);
        }$d->forceFill(['status' => PharmacyDispensationStatus::Separated->value, 'updated_by' => $actor->id])->save();
        $this->notifications->notifyPermission('pharmacy_dispensations.deliver', ['title' => 'Dispensação pronta', 'message' => $d->dispensation_number, 'category' => 'clinical', 'severity' => 'info', 'unit_id' => $d->unit_id, 'metadata' => $this->meta($d)]);

        return $d->refresh();
    }

    public function dispense(PharmacyDispensation $d, User $actor, ?Request $request = null): PharmacyDispensation
    {
        foreach ($d->items as $item) {
            $this->items->dispense($item, $actor, $request);
        }$d->forceFill(['status' => PharmacyDispensationStatus::Dispensed->value, 'dispensed_at' => now(), 'dispensed_by' => $actor->id, 'updated_by' => $actor->id])->save();
        $this->record($d, $actor, 'Dispensação farmacêutica realizada', 'Medicamentos dispensados com rastreabilidade por lote.');
        $this->audit->success('pharmacy.dispensation_dispensed', $d, $this->meta($d), $request);

        return $d->refresh();
    }

    public function deliver(PharmacyDispensation $d, User $actor, string $to = '', ?Request $request = null): PharmacyDispensation
    {
        $d->forceFill(['status' => PharmacyDispensationStatus::Delivered->value, 'delivered_at' => now(), 'delivered_to' => $to ?: $d->patient?->display_name, 'updated_by' => $actor->id])->save();
        $this->audit->info('pharmacy.dispensation_delivered', $d, $this->meta($d), $request);

        return $d->refresh();
    }

    public function cancel(PharmacyDispensation $d, User $actor, string $reason, ?Request $request = null): PharmacyDispensation
    {
        $d->forceFill(['status' => PharmacyDispensationStatus::Cancelled->value, 'cancelled_at' => now(), 'cancellation_reason' => $reason, 'updated_by' => $actor->id])->save();
        $this->audit->warning('pharmacy.dispensation_cancelled', $d, $this->meta($d), $request);

        return $d->refresh();
    }

    private function assertPrescriptionApproved(int $id): void
    {
        $p = MedicalPrescription::query()->findOrFail($id);
        $review = $p->pharmacyReviews()->latest()->first();
        if (! $review?->approved_for_dispensation) {
            throw ValidationException::withMessages(['prescription_id' => 'Prescrição exige revisão farmacêutica aprovada para dispensação.']);
        }
    }

    private function record(PharmacyDispensation $d, User $actor, string $title, string $content): void
    {
        MedicalRecordEntry::query()->create(['unit_id' => $d->unit_id, 'patient_id' => $d->patient_id, 'medical_record_id' => $d->prescription?->medical_record_id ?? $d->hemodialysisSession?->medical_record_id, 'category' => 'pharmacy', 'entry_type' => 'dispensation', 'title' => $title, 'content' => $content, 'status' => 'finalized', 'is_signed' => false, 'recorded_at' => now(), 'metadata' => $this->meta($d), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->timeline->automatic($d->patient, ['event_type' => 'pharmacy_dispensation', 'category' => 'medical_record', 'title' => $title, 'summary' => $d->dispensation_number, 'severity' => 'info', 'visibility' => 'restricted', 'metadata' => $this->meta($d)], $actor, $d);
    }

    private function nextNumber(int $unitId): string
    {
        return 'PH-'.now()->format('Ymd').'-'.str_pad((string) (PharmacyDispensation::query()->where('unit_id', $unitId)->withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT);
    }

    private function meta(PharmacyDispensation $d): array
    {
        return ['patient_id' => $d->patient_id, 'prescription_id' => $d->prescription_id, 'session_id' => $d->hemodialysis_session_id, 'dispensation_id' => $d->id, 'unit_id' => $d->unit_id, 'status' => $d->status?->value];
    }
}
