<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Clinical\Models\PatientDocumentVersion;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PatientDocumentVersionService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function list(PatientDocument $document): Collection
    {
        return $document->versions()->with('uploadedBy')->get();
    }

    public function restore(PatientDocument $document, PatientDocumentVersion $version, User $actor, ?Request $request = null): PatientDocument
    {
        abort_unless($version->patient_document_id === $document->id, 404);

        $old = ['current_version_id' => $document->current_version_id];
        $document->forceFill(['current_version_id' => $version->id, 'updated_by' => $actor->id])->save();

        $this->auditLogger->warning('patient_documents.version_restored', $document, [
            'patient_id' => $document->patient_id,
            'document_id' => $document->id,
            'version_id' => $version->id,
            'old_values' => $old,
            'unit_id' => $document->unit_id,
        ], $request);

        return $document->refresh();
    }
}
