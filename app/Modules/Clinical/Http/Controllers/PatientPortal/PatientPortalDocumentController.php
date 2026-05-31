<?php

namespace App\Modules\Clinical\Http\Controllers\PatientPortal;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Clinical\Services\PatientPortalAccessService;
use App\Modules\Clinical\Services\PatientPortalDocumentService;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientPortalDocumentController extends Controller
{
    public function index(PatientPortalDocumentService $documents): View
    {
        return view('patient-portal.documents.index', ['documents' => $documents->query(auth('patient')->user())->paginate(10)]);
    }

    public function show(Request $request, PatientDocument $document, PatientPortalAccessService $access, AuditLogger $audit): View
    {
        $account = auth('patient')->user();
        abort_unless($access->canSeeDocument($account, $document), 403);
        $audit->log(['event' => 'patient_portal.document_viewed', 'auditable' => $document, 'metadata' => ['patient_id' => $account->patient_id, 'portal_account_id' => $account->id, 'document_id' => $document->id, 'unit_id' => $account->unit_id], 'request' => $request, 'user_id' => null]);

        return view('patient-portal.documents.show', ['document' => $document->load('category', 'currentVersion')]);
    }

    public function download(Request $request, PatientDocument $document, PatientPortalDocumentService $documents): StreamedResponse
    {
        return $documents->download(auth('patient')->user(), $document, $request);
    }
}
