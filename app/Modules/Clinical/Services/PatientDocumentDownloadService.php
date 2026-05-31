<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Clinical\Models\PatientDocumentVersion;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientDocumentDownloadService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function download(PatientDocument $document, ?PatientDocumentVersion $version, User $actor, ?Request $request = null): StreamedResponse
    {
        $version ??= $document->currentVersion;
        abort_unless($version && $version->patient_document_id === $document->id, 404);
        abort_unless(Storage::disk($version->disk)->exists($version->path), 404);

        $event = $document->confidentiality_level === 'sensitive'
            ? 'patient_documents.sensitive_accessed'
            : 'patient_documents.downloaded';

        $this->auditLogger->success($event, $document, [
            'patient_id' => $document->patient_id,
            'document_id' => $document->id,
            'version_id' => $version->id,
            'category_id' => $document->category_id,
            'unit_id' => $document->unit_id,
            'file_checksum' => $version->checksum,
            'confidentiality_level' => $document->confidentiality_level,
        ], $request);

        return Storage::disk($version->disk)->download($version->path, $version->original_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
