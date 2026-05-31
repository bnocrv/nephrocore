<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Enums\PatientDocumentConfidentiality;
use App\Modules\Clinical\Enums\PatientDocumentStatus;
use App\Modules\Clinical\Enums\PatientDocumentType;
use App\Modules\Clinical\Http\Requests\ApprovePatientDocumentRequest;
use App\Modules\Clinical\Http\Requests\RejectPatientDocumentRequest;
use App\Modules\Clinical\Http\Requests\StorePatientDocumentRequest;
use App\Modules\Clinical\Http\Requests\UpdatePatientDocumentRequest;
use App\Modules\Clinical\Http\Requests\UploadPatientDocumentVersionRequest;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Clinical\Models\PatientDocumentCategory;
use App\Modules\Clinical\Models\PatientDocumentVersion;
use App\Modules\Clinical\Services\PatientDocumentDownloadService;
use App\Modules\Clinical\Services\PatientDocumentService;
use App\Modules\Clinical\Services\PatientDocumentUploadService;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientDocumentController extends Controller
{
    public function index(Request $request, Patient $patient): View
    {
        $this->authorize('viewAny', [PatientDocument::class, $patient]);

        $documents = PatientDocument::query()
            ->with('category', 'currentVersion')
            ->byPatient($patient->id)
            ->active()
            ->search($request->string('search')->toString())
            ->byCategory($request->input('category_id'))
            ->when($request->input('status'), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->input('confidentiality_level'), fn ($query, string $level) => $query->where('confidentiality_level', $level))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('pages.clinical.patients.documents.index', [
            'patient' => $patient,
            'documents' => $documents,
            'categories' => PatientDocumentCategory::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'statuses' => PatientDocumentStatus::cases(),
            'confidentialities' => PatientDocumentConfidentiality::cases(),
            'metrics' => $this->metrics($patient),
            'filters' => $request->only(['search', 'category_id', 'status', 'confidentiality_level']),
        ]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', [PatientDocument::class, $patient]);

        return view('pages.clinical.patients.documents.create', $this->formData($patient, new PatientDocument()));
    }

    public function store(StorePatientDocumentRequest $request, Patient $patient, PatientDocumentService $documents): RedirectResponse
    {
        $this->authorize('create', [PatientDocument::class, $patient]);
        $document = $documents->create($patient, $request->validated(), $request->user(), $request);

        return redirect()->route('clinical.patients.documents.show', [$patient, $document])->with('success', 'Documento enviado com segurança.');
    }

    public function show(Patient $patient, PatientDocument $document): View
    {
        $this->assertPatientDocument($patient, $document);
        $this->authorize('view', $document);

        return view('pages.clinical.patients.documents.show', [
            'patient' => $patient,
            'document' => $document->load('category', 'currentVersion.uploadedBy', 'versions.uploadedBy', 'approvedBy', 'rejectedBy'),
        ]);
    }

    public function edit(Patient $patient, PatientDocument $document): View
    {
        $this->assertPatientDocument($patient, $document);
        $this->authorize('update', $document);

        return view('pages.clinical.patients.documents.edit', $this->formData($patient, $document));
    }

    public function update(UpdatePatientDocumentRequest $request, Patient $patient, PatientDocument $document, PatientDocumentService $documents): RedirectResponse
    {
        $this->assertPatientDocument($patient, $document);
        $this->authorize('update', $document);
        $documents->update($document, $request->validated(), $request->user(), $request);

        return redirect()->route('clinical.patients.documents.show', [$patient, $document])->with('success', 'Metadados do documento atualizados.');
    }

    public function uploadVersion(UploadPatientDocumentVersionRequest $request, Patient $patient, PatientDocument $document, PatientDocumentUploadService $uploads): RedirectResponse
    {
        $this->assertPatientDocument($patient, $document);
        $this->authorize('update', $document);
        $uploads->upload($document, $request->file('file'), $request->user(), $request->input('notes'), $request);

        return back()->with('success', 'Nova versão enviada.');
    }

    public function download(Request $request, Patient $patient, PatientDocument $document, PatientDocumentDownloadService $downloads): StreamedResponse
    {
        $this->assertPatientDocument($patient, $document);
        $this->authorize('download', $document);

        return $downloads->download($document->load('currentVersion'), null, $request->user(), $request);
    }

    public function downloadVersion(Request $request, Patient $patient, PatientDocument $document, PatientDocumentVersion $version, PatientDocumentDownloadService $downloads): StreamedResponse
    {
        $this->assertPatientDocument($patient, $document);
        abort_unless($version->patient_document_id === $document->id, 404);
        $this->authorize('download', $document);

        return $downloads->download($document, $version, $request->user(), $request);
    }

    public function approve(ApprovePatientDocumentRequest $request, Patient $patient, PatientDocument $document, PatientDocumentService $documents): RedirectResponse
    {
        $this->assertPatientDocument($patient, $document);
        $this->authorize('approve', $document);
        $documents->approve($document, $request->user(), $request);

        return back()->with('success', 'Documento aprovado.');
    }

    public function reject(RejectPatientDocumentRequest $request, Patient $patient, PatientDocument $document, PatientDocumentService $documents): RedirectResponse
    {
        $this->assertPatientDocument($patient, $document);
        $this->authorize('reject', $document);
        $documents->reject($document, $request->validated('rejection_reason'), $request->user(), $request);

        return back()->with('warning', 'Documento rejeitado.');
    }

    public function archive(Request $request, Patient $patient, PatientDocument $document, PatientDocumentService $documents): RedirectResponse
    {
        $this->assertPatientDocument($patient, $document);
        $this->authorize('archive', $document);
        $documents->archive($document, $request->user(), $request);

        return redirect()->route('clinical.patients.documents.index', $patient)->with('warning', 'Documento arquivado.');
    }

    public function portalVisibility(Request $request, Patient $patient, PatientDocument $document, AuditLogger $auditLogger): RedirectResponse
    {
        $this->assertPatientDocument($patient, $document);
        abort_unless($request->user()?->hasPermission('patient_portal.manage_visibility'), 403);
        $data = $request->validate([
            'patient_visible' => ['nullable', 'boolean'],
            'patient_visible_from' => ['nullable', 'date'],
            'patient_visible_until' => ['nullable', 'date', 'after_or_equal:patient_visible_from'],
        ]);
        $document->forceFill([
            'patient_visible' => $request->boolean('patient_visible'),
            'patient_visible_from' => $data['patient_visible_from'] ?? null,
            'patient_visible_until' => $data['patient_visible_until'] ?? null,
            'updated_by' => $request->user()->id,
        ])->save();
        $auditLogger->success('patient_portal.document_visibility_changed', $document, ['patient_id' => $patient->id, 'document_id' => $document->id, 'unit_id' => $document->unit_id, 'patient_visible' => $document->patient_visible], $request);

        return back()->with('success', 'Visibilidade no portal atualizada.');
    }

    private function formData(Patient $patient, PatientDocument $document): array
    {
        return [
            'patient' => $patient,
            'document' => $document,
            'categories' => PatientDocumentCategory::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'types' => PatientDocumentType::cases(),
            'statuses' => PatientDocumentStatus::cases(),
            'confidentialities' => PatientDocumentConfidentiality::cases(),
        ];
    }

    private function assertPatientDocument(Patient $patient, PatientDocument $document): void
    {
        abort_unless((int) $document->patient_id === (int) $patient->id, 404);
    }

    private function metrics(Patient $patient): array
    {
        $base = PatientDocument::query()->byPatient($patient->id);

        return [
            'total' => (clone $base)->count(),
            'pending' => (clone $base)->pendingReview()->count(),
            'expired' => (clone $base)->expired()->count(),
            'approved' => (clone $base)->approved()->count(),
        ];
    }
}
