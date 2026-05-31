<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Enums\MultidisciplinaryDiscipline;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteConfidentiality;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteStatus;
use App\Modules\Clinical\Http\Requests\CancelMultidisciplinaryNoteRequest;
use App\Modules\Clinical\Http\Requests\CorrectMultidisciplinaryNoteRequest;
use App\Modules\Clinical\Http\Requests\FinalizeMultidisciplinaryNoteRequest;
use App\Modules\Clinical\Http\Requests\StoreMultidisciplinaryNoteRequest;
use App\Modules\Clinical\Http\Requests\UpdateMultidisciplinaryNoteRequest;
use App\Modules\Clinical\Models\MultidisciplinaryNote;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\ClinicalProfileSummaryService;
use App\Modules\Clinical\Services\MultidisciplinaryNoteCorrectionService;
use App\Modules\Clinical\Services\MultidisciplinaryNoteFinalizeService;
use App\Modules\Clinical\Services\MultidisciplinaryNoteSearchService;
use App\Modules\Clinical\Services\MultidisciplinaryNoteService;
use App\Modules\Clinical\Services\MultidisciplinaryNoteSummaryService;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MultidisciplinaryNoteController extends Controller
{
    public function index(Request $request, Patient $patient, MultidisciplinaryNoteSearchService $search): View
    {
        $this->authorize('viewAny', [MultidisciplinaryNote::class, $patient]);

        return view('pages.clinical.patients.medical-record.multidisciplinary-notes.index', $this->formData($patient) + [
            'notes' => $search->paginate($patient, $request->only(['search', 'discipline', 'status', 'confidentiality_level', 'important', 'follow_up', 'from', 'to', 'professional_id']), $request->user()),
            'filters' => $request->only(['search', 'discipline', 'status', 'confidentiality_level', 'important', 'follow_up', 'from', 'to', 'professional_id']),
            'metrics' => [
                'drafts' => $patient->multidisciplinaryNotes()->draft()->count(),
                'finalized' => $patient->multidisciplinaryNotes()->finalized()->count(),
                'follow_up' => $patient->multidisciplinaryNotes()->requiringFollowUp()->count(),
                'important' => $patient->multidisciplinaryNotes()->important()->count(),
            ],
        ]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', [MultidisciplinaryNote::class, $patient]);

        return view('pages.clinical.patients.medical-record.multidisciplinary-notes.create', $this->formData($patient, new MultidisciplinaryNote([
            'discipline' => MultidisciplinaryDiscipline::Nursing->value,
            'confidentiality_level' => MultidisciplinaryNoteConfidentiality::Normal->value,
        ])));
    }

    public function store(StoreMultidisciplinaryNoteRequest $request, Patient $patient, MultidisciplinaryNoteService $service): RedirectResponse
    {
        $this->authorize('create', [MultidisciplinaryNote::class, $patient]);
        $note = $service->createDraft($patient, $this->payload($request), $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.multidisciplinary-notes.show', [$patient, $note])->with('success', 'Nota multidisciplinar salva como rascunho.');
    }

    public function show(Request $request, Patient $patient, MultidisciplinaryNote $note, AuditLogger $auditLogger, MultidisciplinaryNoteService $service): View
    {
        $this->assertPatient($patient, $note);
        $this->authorize('view', $note);

        if ($note->confidentiality_level === MultidisciplinaryNoteConfidentiality::Confidential->value) {
            $auditLogger->warning('multidisciplinary_notes.confidential_accessed', $note, $service->meta($note), $request);
        }

        return view('pages.clinical.patients.medical-record.multidisciplinary-notes.show', $this->formData($patient, $note->load('createdBy', 'updatedBy', 'finalizedBy', 'medicalRecordEntry', 'corrections.finalizedBy', 'correctionOf')));
    }

    public function edit(Patient $patient, MultidisciplinaryNote $note): View
    {
        $this->assertPatient($patient, $note);
        $this->authorize('update', $note);

        return view('pages.clinical.patients.medical-record.multidisciplinary-notes.edit', $this->formData($patient, $note));
    }

    public function update(UpdateMultidisciplinaryNoteRequest $request, Patient $patient, MultidisciplinaryNote $note, MultidisciplinaryNoteService $service): RedirectResponse
    {
        $this->assertPatient($patient, $note);
        $this->authorize('update', $note);
        $service->update($note, $this->payload($request), $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.multidisciplinary-notes.show', [$patient, $note])->with('success', 'Rascunho multidisciplinar atualizado.');
    }

    public function finalize(FinalizeMultidisciplinaryNoteRequest $request, Patient $patient, MultidisciplinaryNote $note, MultidisciplinaryNoteFinalizeService $service): RedirectResponse
    {
        $this->assertPatient($patient, $note);
        $this->authorize('finalize', $note);
        $service->finalize($note, $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.multidisciplinary-notes.show', [$patient, $note])->with('success', 'Nota multidisciplinar finalizada e vinculada ao prontuário.');
    }

    public function correct(Patient $patient, MultidisciplinaryNote $note): View
    {
        $this->assertPatient($patient, $note);
        $this->authorize('correct', $note);

        return view('pages.clinical.patients.medical-record.multidisciplinary-notes.correct', $this->formData($patient, $note));
    }

    public function storeCorrection(CorrectMultidisciplinaryNoteRequest $request, Patient $patient, MultidisciplinaryNote $note, MultidisciplinaryNoteCorrectionService $service): RedirectResponse
    {
        $this->assertPatient($patient, $note);
        $this->authorize('correct', $note);
        $correction = $service->correct($note, $this->payload($request), $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.multidisciplinary-notes.show', [$patient, $correction])->with('success', 'Correção multidisciplinar registrada sem sobrescrever a nota original.');
    }

    public function cancel(CancelMultidisciplinaryNoteRequest $request, Patient $patient, MultidisciplinaryNote $note, MultidisciplinaryNoteService $service): RedirectResponse
    {
        $this->assertPatient($patient, $note);
        $this->authorize('cancel', $note);
        $service->cancel($note, $request->validated()['reason'], $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.multidisciplinary-notes.show', [$patient, $note])->with('warning', 'Nota multidisciplinar cancelada com rastreabilidade.');
    }

    private function formData(Patient $patient, ?MultidisciplinaryNote $note = null): array
    {
        return [
            'patient' => $patient,
            'note' => $note,
            'disciplines' => MultidisciplinaryDiscipline::cases(),
            'statuses' => MultidisciplinaryNoteStatus::cases(),
            'confidentialities' => MultidisciplinaryNoteConfidentiality::cases(),
            'clinicalProfile' => app(ClinicalProfileSummaryService::class)->forPatient($patient),
            'summaryService' => app(MultidisciplinaryNoteSummaryService::class),
            'fieldMap' => collect(MultidisciplinaryDiscipline::cases())->mapWithKeys(fn ($discipline) => [$discipline->value => $discipline->fields()])->all(),
        ];
    }

    private function assertPatient(Patient $patient, MultidisciplinaryNote $note): void
    {
        abort_unless((int) $note->patient_id === (int) $patient->id, 404);
    }

    private function payload(Request $request): array
    {
        $data = $request->validated();
        foreach (['is_important', 'requires_follow_up'] as $field) {
            $data[$field] = $request->boolean($field);
        }
        $data['structured_data'] = array_filter($data['structured_data'] ?? [], fn ($value) => filled($value));

        return $data;
    }
}
