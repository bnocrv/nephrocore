<?php

namespace App\Modules\Compliance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Models\SignedDocument;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Compliance\Services\DigitalSignatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SignedDocumentController extends Controller
{
    public function download(SignedDocument $signedDocument): StreamedResponse
    {
        $this->authorize('download', $signedDocument);
        app(AuditLogger::class)->success('signed_documents.downloaded', $signedDocument, ['signed_document_id' => $signedDocument->id, 'signature_request_id' => $signedDocument->digital_signature_request_id], request());

        return Storage::disk($signedDocument->disk)->download($signedDocument->path, $signedDocument->signed_name);
    }

    public function manifest(SignedDocument $signedDocument): StreamedResponse
    {
        $this->authorize('download', $signedDocument);
        abort_unless($signedDocument->manifest_path, 404);
        app(AuditLogger::class)->success('signed_documents.manifest_downloaded', $signedDocument, ['signed_document_id' => $signedDocument->id, 'signature_request_id' => $signedDocument->digital_signature_request_id], request());

        return Storage::disk($signedDocument->disk)->download($signedDocument->manifest_path, 'manifest-'.$signedDocument->signed_name);
    }

    public function validateDocument(SignedDocument $signedDocument, DigitalSignatureService $service): RedirectResponse
    {
        $this->authorize('validate', $signedDocument);
        $service->validateSignedDocument($signedDocument, request());

        return back()->with('success', 'Documento assinado validado.');
    }
}
