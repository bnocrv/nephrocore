<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientPortalDocumentService
{
    public function __construct(private readonly AuditLogger $auditLogger, private readonly PatientPortalAccessService $access) {}

    public function query(PatientPortalAccount $account)
    {
        return PatientDocument::query()->with('category', 'currentVersion')->where('patient_id', $account->patient_id)->where('unit_id', $account->unit_id)->active()->approved()->patientVisible();
    }

    public function download(PatientPortalAccount $account, PatientDocument $document, Request $request): StreamedResponse
    {
        abort_unless($this->access->canSeeDocument($account, $document), 403);
        $version = $document->currentVersion;
        abort_unless($version && Storage::disk($version->disk)->exists($version->path), 404);
        $this->auditLogger->log(['event' => 'patient_portal.document_downloaded', 'auditable' => $document, 'metadata' => [
            'patient_id' => $account->patient_id,
            'portal_account_id' => $account->id,
            'document_id' => $document->id,
            'unit_id' => $account->unit_id,
        ], 'request' => $request, 'user_id' => null]);

        return Storage::disk($version->disk)->download($version->path, $version->original_name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
