<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\ExamAttachmentType;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Clinical\Models\ExamResultAttachment;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamResultAttachmentService
{
    public const DIRECTORY = 'private/exam-results';

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly PatientTimelineService $timeline,
    ) {}

    public function upload(ExamRequest $examRequest, UploadedFile $file, array $data, User $actor, ?Request $request = null, ?ExamRequestItem $item = null): ExamResultAttachment
    {
        $contents = file_get_contents($file->getRealPath());
        $checksum = hash('sha256', $contents ?: '');
        $stored = $examRequest->patient_id.'-'.now()->format('YmdHis').'-'.str()->random(16).'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs(self::DIRECTORY, $stored);

        $attachment = ExamResultAttachment::query()->create([
            'unit_id' => $examRequest->unit_id,
            'patient_id' => $examRequest->patient_id,
            'exam_request_id' => $examRequest->id,
            'exam_request_item_id' => $item?->id,
            'original_name' => $file->getClientOriginalName(),
            'stored_name' => $stored,
            'disk' => config('filesystems.default', 'local'),
            'path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'extension' => strtolower($file->getClientOriginalExtension()),
            'size_bytes' => $file->getSize(),
            'checksum' => $checksum,
            'attachment_type' => $data['attachment_type'] ?? ExamAttachmentType::LaboratoryReport->value,
            'description' => $data['description'] ?? null,
            'uploaded_by' => $actor->id,
            'uploaded_at' => now(),
            'metadata' => ['patient_document_id' => null],
        ]);

        if (($data['create_patient_document'] ?? true) && class_exists(PatientDocument::class)) {
            $document = PatientDocument::query()->create([
                'unit_id' => $examRequest->unit_id,
                'patient_id' => $examRequest->patient_id,
                'title' => 'Resultado de exame '.$examRequest->request_number,
                'description' => $attachment->description,
                'document_type' => 'exam_report',
                'status' => 'approved',
                'confidentiality_level' => 'restricted',
                'active' => true,
                'metadata' => ['exam_attachment_id' => $attachment->id, 'file_path' => $path, 'checksum' => $checksum],
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
                'uploaded_by' => $actor->id,
                'file_path' => $path,
            ]);
            $attachment->forceFill(['metadata' => ['patient_document_id' => $document->id]])->save();
        }

        $this->auditLogger->success('exam_attachments.uploaded', $attachment, $this->meta($attachment), $request);
        $this->timeline->automatic($examRequest->patient, ['event_type' => 'exam_attachment', 'category' => 'medical_record', 'title' => 'Anexo de resultado enviado', 'summary' => $attachment->original_name, 'severity' => 'info', 'visibility' => 'restricted', 'metadata' => $this->meta($attachment)], $actor, $attachment, $request);

        return $attachment->refresh();
    }

    public function download(ExamResultAttachment $attachment, User $actor, ?Request $request = null): StreamedResponse
    {
        $this->auditLogger->success('exam_attachments.downloaded', $attachment, $this->meta($attachment), $request);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    private function meta(ExamResultAttachment $attachment): array
    {
        return ['patient_id' => $attachment->patient_id, 'exam_request_id' => $attachment->exam_request_id, 'exam_item_id' => $attachment->exam_request_item_id, 'attachment_id' => $attachment->id, 'unit_id' => $attachment->unit_id, 'checksum' => $attachment->checksum];
    }
}
