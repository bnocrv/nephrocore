<?php

namespace App\Modules\Pharmacy\Services;

use App\Models\User;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Pharmacy\Enums\PharmacyInterventionStatus;
use App\Modules\Pharmacy\Models\PharmacyIntervention;
use Illuminate\Http\Request;

class PharmacyInterventionService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications, private readonly PatientTimelineService $timeline) {}

    public function create(array $data, User $actor, ?Request $request = null): PharmacyIntervention
    {
        $m = PharmacyIntervention::query()->create($data + ['unit_id' => $data['unit_id'] ?? session('current_unit_id'), 'status' => $data['status'] ?? PharmacyInterventionStatus::Open->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->record($m, $actor, 'Intervenção farmacêutica', $m->description ?: $m->title);
        $this->audit->warning('pharmacy.intervention_created', $m, $this->meta($m), $request);
        $this->notifications->notifyPermission('pharmacy_interventions.view', ['title' => 'Intervenção farmacêutica criada', 'message' => $m->title, 'category' => 'clinical', 'severity' => $m->severity?->value === 'critical' ? 'critical' : 'warning', 'unit_id' => $m->unit_id, 'metadata' => $this->meta($m)]);

        return $m->refresh();
    }

    public function resolve(PharmacyIntervention $m, array $data, User $actor, ?Request $request = null): PharmacyIntervention
    {
        $m->forceFill(['status' => PharmacyInterventionStatus::Resolved->value, 'outcome' => $data['outcome'] ?? $m->outcome, 'accepted' => $data['accepted'] ?? $m->accepted, 'responded_at' => now(), 'responded_by' => $actor->id, 'updated_by' => $actor->id])->save();
        $this->audit->success('pharmacy.intervention_resolved', $m, $this->meta($m), $request);
        $this->timeline($m, $actor, 'Intervenção farmacêutica resolvida', 'info');

        return $m->refresh();
    }

    private function record(PharmacyIntervention $m, User $actor, string $title, string $content): void
    {
        MedicalRecordEntry::query()->create(['unit_id' => $m->unit_id, 'patient_id' => $m->patient_id, 'medical_record_id' => $m->prescription?->medical_record_id, 'category' => 'pharmacy', 'entry_type' => 'clinical_note', 'title' => $title, 'content' => $content, 'status' => 'finalized', 'is_signed' => false, 'recorded_at' => now(), 'metadata' => $this->meta($m), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->timeline($m, $actor, $title, $m->severity?->value === 'critical' ? 'critical' : 'warning');
    }

    private function timeline(PharmacyIntervention $m, User $actor, string $title, string $severity): void
    {
        $this->timeline->automatic($m->patient, ['event_type' => 'pharmacy_intervention', 'category' => 'medical_record', 'title' => $title, 'summary' => $m->title, 'severity' => $severity, 'visibility' => 'restricted', 'is_important' => $severity !== 'info', 'metadata' => $this->meta($m)], $actor, $m);
    }

    public function meta(PharmacyIntervention $m): array
    {
        return ['patient_id' => $m->patient_id, 'prescription_id' => $m->prescription_id, 'review_id' => $m->review_id, 'intervention_id' => $m->id, 'unit_id' => $m->unit_id];
    }
}
