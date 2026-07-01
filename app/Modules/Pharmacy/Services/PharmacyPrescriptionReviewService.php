<?php

namespace App\Modules\Pharmacy\Services;

use App\Models\User;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Pharmacy\Enums\PharmacyReviewStatus;
use App\Modules\Pharmacy\Enums\PharmacyRiskLevel;
use App\Modules\Pharmacy\Models\PharmacyPrescriptionReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PharmacyPrescriptionReviewService
{
    public function __construct(private readonly PharmacyClinicalValidationService $validation, private readonly PharmacyInterventionService $interventions, private readonly AuditLogger $audit, private readonly NotificationService $notifications, private readonly PatientTimelineService $timeline) {}

    public function createForPrescription(MedicalPrescription $p, ?User $actor = null, ?Request $request = null): ?PharmacyPrescriptionReview
    {
        if (! Schema::hasTable('pharmacy_prescription_reviews')) {
            return null;
        }$alerts = $this->validation->validate($p);
        $critical = filled($alerts['allergy']) || filled($alerts['dosage']);
        $risk = $critical ? PharmacyRiskLevel::Critical : (filled($alerts['interaction']) || filled($alerts['stock']) ? PharmacyRiskLevel::High : PharmacyRiskLevel::Low);
        $review = PharmacyPrescriptionReview::query()->updateOrCreate(['prescription_id' => $p->id], ['unit_id' => $p->unit_id, 'patient_id' => $p->patient_id, 'status' => PharmacyReviewStatus::Pending->value, 'risk_level' => $risk->value, 'clinical_notes' => collect($alerts)->flatten()->implode("\n"), 'has_allergy_alert' => filled($alerts['allergy']), 'has_interaction_alert' => filled($alerts['interaction']), 'has_dosage_alert' => filled($alerts['dosage']), 'approved_for_dispensation' => false, 'metadata' => ['alerts' => $alerts], 'created_by' => $actor?->id, 'updated_by' => $actor?->id]);
        $this->audit->info('pharmacy.review_created', $review, $this->meta($review), $request);
        $this->timeline->automatic($p->patient, ['event_type' => 'pharmacy_review', 'category' => 'medical_record', 'title' => 'Revisão farmacêutica criada', 'summary' => $p->prescription_number, 'severity' => $critical ? 'critical' : 'info', 'visibility' => 'restricted', 'metadata' => $this->meta($review)], $actor, $review, $request);
        $this->notifications->notifyPermission('pharmacy_reviews.view', ['title' => 'Revisão farmacêutica pendente', 'message' => $p->patient->display_name, 'category' => 'clinical', 'severity' => $critical ? 'critical' : 'info', 'unit_id' => $p->unit_id, 'metadata' => $this->meta($review)]);
        foreach ($alerts['allergy'] as $alert) {
            $this->interventions->create(['unit_id' => $p->unit_id, 'patient_id' => $p->patient_id, 'prescription_id' => $p->id, 'review_id' => $review->id, 'intervention_type' => 'allergy', 'severity' => 'critical', 'title' => 'Alerta de alergia', 'description' => $alert, 'recommendation' => 'Revisar medicamento antes da dispensação.'], $actor ?? $p->createdBy ?? User::query()->first());
        }foreach ($alerts['stock'] as $alert) {
            $this->interventions->create(['unit_id' => $p->unit_id, 'patient_id' => $p->patient_id, 'prescription_id' => $p->id, 'review_id' => $review->id, 'intervention_type' => 'stock_unavailable', 'severity' => 'high', 'title' => 'Estoque indisponível', 'description' => $alert, 'recommendation' => 'Avaliar substituição ou compra emergencial.'], $actor ?? $p->createdBy ?? User::query()->first());
        }

        return $review->refresh();
    }

    public function approve(PharmacyPrescriptionReview $r, User $actor, ?Request $request = null): PharmacyPrescriptionReview
    {
        $status = ($r->has_allergy_alert || $r->has_interaction_alert || $r->has_dosage_alert) ? PharmacyReviewStatus::ApprovedWithAlerts : PharmacyReviewStatus::Approved;
        $r->forceFill(['status' => $status->value, 'reviewed_at' => now(), 'reviewed_by' => $actor->id, 'approved_for_dispensation' => true, 'updated_by' => $actor->id])->save();
        $this->audit->success('pharmacy.review_approved', $r, $this->meta($r), $request);
        $this->timeline->automatic($r->patient, ['event_type' => 'pharmacy_review', 'category' => 'medical_record', 'title' => 'Prescrição aprovada pela farmácia', 'summary' => $r->prescription?->prescription_number, 'severity' => $status === PharmacyReviewStatus::ApprovedWithAlerts ? 'warning' : 'info', 'visibility' => 'restricted', 'metadata' => $this->meta($r)], $actor, $r, $request);

        return $r->refresh();
    }

    public function reject(PharmacyPrescriptionReview $r, User $actor, string $notes = '', ?Request $request = null): PharmacyPrescriptionReview
    {
        $r->forceFill(['status' => PharmacyReviewStatus::Rejected->value, 'reviewed_at' => now(), 'reviewed_by' => $actor->id, 'pharmacist_notes' => $notes, 'approved_for_dispensation' => false, 'updated_by' => $actor->id])->save();
        $this->audit->warning('pharmacy.review_rejected', $r, $this->meta($r), $request);

        return $r->refresh();
    }

    private function meta(PharmacyPrescriptionReview $r): array
    {
        return ['patient_id' => $r->patient_id, 'prescription_id' => $r->prescription_id, 'review_id' => $r->id, 'unit_id' => $r->unit_id, 'risk_level' => $r->risk_level?->value, 'status' => $r->status?->value];
    }
}
