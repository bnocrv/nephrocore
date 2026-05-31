<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Enums\SoapNoteConfidentiality;
use App\Modules\Clinical\Enums\SoapNoteStatus;
use App\Modules\Clinical\Http\Requests\CancelMedicalSoapNoteRequest;
use App\Modules\Clinical\Http\Requests\CorrectMedicalSoapNoteRequest;
use App\Modules\Clinical\Http\Requests\FinalizeMedicalSoapNoteRequest;
use App\Modules\Clinical\Http\Requests\StoreMedicalSoapNoteRequest;
use App\Modules\Clinical\Http\Requests\UpdateMedicalSoapNoteRequest;
use App\Modules\Clinical\Models\MedicalSoapNote;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\ClinicalProfileSummaryService;
use App\Modules\Clinical\Services\MedicalSoapNoteCorrectionService;
use App\Modules\Clinical\Services\MedicalSoapNoteFinalizeService;
use App\Modules\Clinical\Services\MedicalSoapNoteSearchService;
use App\Modules\Clinical\Services\MedicalSoapNoteService;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicalSoapNoteController extends Controller
{
    public function index(Request $request, Patient $patient, MedicalSoapNoteSearchService $search): View
    {
        $this->authorize('viewAny', [MedicalSoapNote::class, $patient]);

        return view('pages.clinical.patients.medical-record.soap-notes.index', $this->formData($patient) + [
            'soapNotes' => $search->paginate($patient, $request->only(['search', 'status', 'confidentiality_level', 'important', 'follow_up', 'from', 'to', 'doctor_id']), $request->user()),
            'filters' => $request->only(['search', 'status', 'confidentiality_level', 'important', 'follow_up', 'from', 'to', 'doctor_id']),
            'metrics' => [
                'drafts' => $patient->medicalSoapNotes()->draft()->count(),
                'finalized' => $patient->medicalSoapNotes()->finalized()->count(),
                'follow_up' => $patient->medicalSoapNotes()->requiringFollowUp()->count(),
                'important' => $patient->medicalSoapNotes()->important()->count(),
            ],
        ]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', [MedicalSoapNote::class, $patient]);

        return view('pages.clinical.patients.medical-record.soap-notes.create', $this->formData($patient, new MedicalSoapNote([
            'confidentiality_level' => SoapNoteConfidentiality::Normal->value,
        ])));
    }

    public function store(StoreMedicalSoapNoteRequest $request, Patient $patient, MedicalSoapNoteService $service): RedirectResponse
    {
        $this->authorize('create', [MedicalSoapNote::class, $patient]);
        $note = $service->createDraft($patient, $this->booleanPayload($request), $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.soap-notes.show', [$patient, $note])->with('success', 'Evolução SOAP salva como rascunho.');
    }

    public function show(Request $request, Patient $patient, MedicalSoapNote $soapNote, AuditLogger $auditLogger, MedicalSoapNoteService $soapService): View
    {
        $this->assertPatient($patient, $soapNote);
        $this->authorize('view', $soapNote);

        if ($soapNote->confidentiality_level === SoapNoteConfidentiality::Confidential->value) {
            $auditLogger->warning('soap_notes.confidential_accessed', $soapNote, $soapService->meta($soapNote), $request);
        }

        return view('pages.clinical.patients.medical-record.soap-notes.show', $this->formData($patient, $soapNote->load('createdBy', 'updatedBy', 'finalizedBy', 'medicalRecordEntry', 'corrections.finalizedBy', 'correctionOf')));
    }

    public function edit(Patient $patient, MedicalSoapNote $soapNote): View
    {
        $this->assertPatient($patient, $soapNote);
        $this->authorize('update', $soapNote);

        return view('pages.clinical.patients.medical-record.soap-notes.edit', $this->formData($patient, $soapNote));
    }

    public function update(UpdateMedicalSoapNoteRequest $request, Patient $patient, MedicalSoapNote $soapNote, MedicalSoapNoteService $service): RedirectResponse
    {
        $this->assertPatient($patient, $soapNote);
        $this->authorize('update', $soapNote);
        $service->update($soapNote, $this->booleanPayload($request), $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.soap-notes.show', [$patient, $soapNote])->with('success', 'Rascunho SOAP atualizado.');
    }

    public function finalize(FinalizeMedicalSoapNoteRequest $request, Patient $patient, MedicalSoapNote $soapNote, MedicalSoapNoteFinalizeService $service): RedirectResponse
    {
        $this->assertPatient($patient, $soapNote);
        $this->authorize('finalize', $soapNote);
        $service->finalize($soapNote, $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.soap-notes.show', [$patient, $soapNote])->with('success', 'Evolução SOAP finalizada e vinculada ao prontuário.');
    }

    public function correct(Patient $patient, MedicalSoapNote $soapNote): View
    {
        $this->assertPatient($patient, $soapNote);
        $this->authorize('correct', $soapNote);

        return view('pages.clinical.patients.medical-record.soap-notes.correct', $this->formData($patient, $soapNote));
    }

    public function storeCorrection(CorrectMedicalSoapNoteRequest $request, Patient $patient, MedicalSoapNote $soapNote, MedicalSoapNoteCorrectionService $service): RedirectResponse
    {
        $this->assertPatient($patient, $soapNote);
        $this->authorize('correct', $soapNote);
        $correction = $service->correct($soapNote, $this->booleanPayload($request), $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.soap-notes.show', [$patient, $correction])->with('success', 'Correção SOAP registrada sem sobrescrever a evolução original.');
    }

    public function cancel(CancelMedicalSoapNoteRequest $request, Patient $patient, MedicalSoapNote $soapNote, MedicalSoapNoteService $service): RedirectResponse
    {
        $this->assertPatient($patient, $soapNote);
        $this->authorize('cancel', $soapNote);
        $service->cancel($soapNote, $request->validated()['reason'], $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.soap-notes.show', [$patient, $soapNote])->with('warning', 'Evolução SOAP cancelada com rastreabilidade.');
    }

    private function formData(Patient $patient, ?MedicalSoapNote $soapNote = null): array
    {
        return [
            'patient' => $patient,
            'soapNote' => $soapNote,
            'statuses' => SoapNoteStatus::cases(),
            'confidentialities' => SoapNoteConfidentiality::cases(),
            'clinicalProfile' => app(ClinicalProfileSummaryService::class)->forPatient($patient),
            'recentDocuments' => $patient->documents()->latest()->limit(4)->get(),
            'latestSoapNotes' => $patient->medicalSoapNotes()->finalized()->latestFirst()->limit(5)->get(),
        ];
    }

    private function assertPatient(Patient $patient, MedicalSoapNote $soapNote): void
    {
        abort_unless((int) $soapNote->patient_id === (int) $patient->id, 404);
    }

    private function booleanPayload(Request $request): array
    {
        $data = $request->validated();
        foreach (['is_important', 'requires_follow_up', 'has_critical_alert'] as $field) {
            $data[$field] = $request->boolean($field);
        }

        return $data;
    }
}
