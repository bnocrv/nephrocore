<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\PatientDocumentStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Compliance\Services\DigitalSignatureService;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientDocumentService
{
    public function __construct(
        private readonly PatientDocumentUploadService $uploadService,
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
        private readonly PatientTimelineService $timeline,
    ) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): PatientDocument
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): PatientDocument {
            $file = $data['file'];
            unset($data['file']);
            $data['unit_id'] = $patient->unit_id;
            $data['patient_id'] = $patient->id;
            $data['status'] ??= PatientDocumentStatus::PendingReview->value;
            $data['created_by'] = $actor->id;
            $data['updated_by'] = $actor->id;
            $data['uploaded_by'] = $actor->id;
            $data['type'] = $data['document_type'] ?? 'administrative';
            $data['file_path'] = 'pending-private-upload';

            $document = PatientDocument::query()->create($data);
            $version = $this->uploadService->upload($document, $file, $actor, $data['version_notes'] ?? null, $request);
            $document->forceFill(['file_path' => $version->path])->save();

            $this->auditLogger->success('patient_documents.created', $document, $this->metadata($document), $request);
            $this->timeline->automatic($patient, [
                'event_type' => 'document',
                'category' => 'clinical',
                'title' => 'Documento enviado',
                'summary' => $document->title,
                'severity' => 'info',
                'visibility' => $document->confidentiality_level === 'sensitive' ? 'restricted' : 'normal',
                'metadata' => $this->metadata($document),
            ], $actor, $document, $request);
            $this->notifications->notifyPermission('patient_documents.approve', [
                'title' => 'Documento pendente de aprovação',
                'message' => "Documento {$document->title} foi enviado para {$patient->display_name}.",
                'category' => 'clinical',
                'severity' => 'info',
                'unit_id' => $document->unit_id,
                'metadata' => $this->metadata($document),
                'action_url' => route('clinical.patients.documents.show', [$patient, $document]),
                'action_label' => 'Revisar documento',
            ]);

            return $document->refresh();
        });
    }

    public function update(PatientDocument $document, array $data, User $actor, ?Request $request = null): PatientDocument
    {
        app(DigitalSignatureService::class)->ensureNotSigned($document);

        $old = $document->only(array_keys($data));
        $data['updated_by'] = $actor->id;
        $document->fill($data)->save();

        $this->auditLogger->success('patient_documents.updated', $document, $this->metadata($document) + [
            'old_values' => $old,
        ], $request);

        return $document->refresh();
    }

    public function approve(PatientDocument $document, User $actor, ?Request $request = null): PatientDocument
    {
        $document->forceFill([
            'status' => PatientDocumentStatus::Approved->value,
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'rejected_by' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
            'updated_by' => $actor->id,
        ])->save();

        $this->auditLogger->success('patient_documents.approved', $document, $this->metadata($document), $request);
        $this->timeline->automatic($document->patient, [
            'event_type' => 'document',
            'category' => 'administrative',
            'title' => 'Documento aprovado',
            'summary' => $document->title,
            'severity' => 'info',
            'visibility' => 'normal',
            'metadata' => $this->metadata($document),
        ], $actor, $document, $request);

        return $document->refresh();
    }

    public function reject(PatientDocument $document, string $reason, User $actor, ?Request $request = null): PatientDocument
    {
        $document->forceFill([
            'status' => PatientDocumentStatus::Rejected->value,
            'rejected_by' => $actor->id,
            'rejected_at' => now(),
            'rejection_reason' => $reason,
            'updated_by' => $actor->id,
        ])->save();

        $this->auditLogger->warning('patient_documents.rejected', $document, $this->metadata($document), $request);
        $this->timeline->automatic($document->patient, [
            'event_type' => 'document',
            'category' => 'administrative',
            'title' => 'Documento rejeitado',
            'summary' => $document->title,
            'severity' => 'warning',
            'visibility' => 'restricted',
            'is_important' => true,
            'metadata' => $this->metadata($document),
        ], $actor, $document, $request);
        $this->notifications->notifyUser($document->createdBy ?? $actor, [
            'title' => 'Documento rejeitado',
            'message' => "Documento {$document->title} foi rejeitado.",
            'category' => 'clinical',
            'severity' => 'warning',
            'unit_id' => $document->unit_id,
            'metadata' => $this->metadata($document),
            'action_url' => route('clinical.patients.documents.show', [$document->patient_id, $document]),
            'action_label' => 'Ver documento',
        ]);

        return $document->refresh();
    }

    public function archive(PatientDocument $document, User $actor, ?Request $request = null): PatientDocument
    {
        app(DigitalSignatureService::class)->ensureNotSigned($document);

        $document->forceFill([
            'status' => PatientDocumentStatus::Archived->value,
            'active' => false,
            'updated_by' => $actor->id,
        ])->save();

        $this->auditLogger->warning('patient_documents.archived', $document, $this->metadata($document), $request);

        return $document->refresh();
    }

    public function markExpired(PatientDocument $document, User $actor, ?Request $request = null): PatientDocument
    {
        $document->forceFill(['status' => PatientDocumentStatus::Expired->value, 'updated_by' => $actor->id])->save();
        $this->auditLogger->warning('patient_documents.expired', $document, $this->metadata($document), $request);
        $this->timeline->automatic($document->patient, [
            'event_type' => 'document',
            'category' => 'administrative',
            'title' => 'Documento vencido',
            'summary' => $document->title,
            'severity' => 'warning',
            'visibility' => 'normal',
            'is_important' => true,
            'metadata' => $this->metadata($document),
        ], $actor, $document, $request);

        return $document->refresh();
    }

    private function metadata(PatientDocument $document): array
    {
        return [
            'patient_id' => $document->patient_id,
            'document_id' => $document->id,
            'version_id' => $document->current_version_id,
            'category_id' => $document->category_id,
            'unit_id' => $document->unit_id,
            'file_checksum' => $document->currentVersion?->checksum,
            'confidentiality_level' => $document->confidentiality_level,
        ];
    }
}
