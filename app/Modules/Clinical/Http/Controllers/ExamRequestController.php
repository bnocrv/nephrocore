<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Enums\ExamCategory;
use App\Modules\Clinical\Enums\ExamRequestPriority;
use App\Modules\Clinical\Enums\ExamRequestStatus;
use App\Modules\Clinical\Http\Requests\CancelExamRequestRequest;
use App\Modules\Clinical\Http\Requests\StoreExamRequestRequest;
use App\Modules\Clinical\Http\Requests\SubmitExamRequestRequest;
use App\Modules\Clinical\Http\Requests\UpdateExamRequestRequest;
use App\Modules\Clinical\Models\ExamCatalogItem;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\ClinicalProfileSummaryService;
use App\Modules\Clinical\Services\ExamRequestService;
use App\Modules\Clinical\Services\ExamSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamRequestController extends Controller
{
    public function index(Request $request, Patient $patient, ExamSearchService $search): View
    {
        $this->authorize('viewAny', [ExamRequest::class, $patient]);

        return view('pages.clinical.patients.medical-record.exams.index', $this->data($patient) + [
            'examRequests' => $search->paginate($patient, $request->only(['status', 'priority', 'from', 'to', 'critical', 'category'])),
            'filters' => $request->only(['status', 'priority', 'from', 'to', 'critical', 'category']),
            'metrics' => ['pending' => $patient->examRequests()->pending()->count(), 'critical' => $patient->examRequests()->critical()->count(), 'recent' => $patient->examRequests()->resulted()->where('resulted_at', '>=', now()->subDays(7))->count()],
        ]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', [ExamRequest::class, $patient]);

        return view('pages.clinical.patients.medical-record.exams.create', $this->data($patient, new ExamRequest(['priority' => 'routine'])));
    }

    public function store(StoreExamRequestRequest $request, Patient $patient, ExamRequestService $service): RedirectResponse
    {
        $this->authorize('create', [ExamRequest::class, $patient]);
        $examRequest = $service->create($patient, $request->validated(), $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.exams.show', [$patient, $examRequest])->with('success', 'Solicitação de exames criada.');
    }

    public function show(Patient $patient, ExamRequest $examRequest): View
    {
        $this->assertPatient($patient, $examRequest);
        $this->authorize('view', $examRequest);

        return view('pages.clinical.patients.medical-record.exams.show', $this->data($patient, $examRequest->load('items.attachments', 'attachments', 'diagnosis', 'soapNote', 'requestedBy')));
    }

    public function edit(Patient $patient, ExamRequest $examRequest): View
    {
        $this->assertPatient($patient, $examRequest);
        $this->authorize('update', $examRequest);

        return view('pages.clinical.patients.medical-record.exams.edit', $this->data($patient, $examRequest->load('items')));
    }

    public function update(UpdateExamRequestRequest $request, Patient $patient, ExamRequest $examRequest, ExamRequestService $service): RedirectResponse
    {
        $this->assertPatient($patient, $examRequest);
        $this->authorize('update', $examRequest);
        $service->update($examRequest, $request->validated(), $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.exams.show', [$patient, $examRequest])->with('success', 'Solicitação atualizada.');
    }

    public function submit(SubmitExamRequestRequest $request, Patient $patient, ExamRequest $examRequest, ExamRequestService $service): RedirectResponse
    {
        $this->assertPatient($patient, $examRequest);
        $this->authorize('submit', $examRequest);
        $service->submit($examRequest, $request->user(), $request);

        return back()->with('success', 'Solicitação enviada ao fluxo de exames.');
    }

    public function cancel(CancelExamRequestRequest $request, Patient $patient, ExamRequest $examRequest, ExamRequestService $service): RedirectResponse
    {
        $this->assertPatient($patient, $examRequest);
        $this->authorize('cancel', $examRequest);
        $service->cancel($examRequest, $request->validated()['reason'], $request->user(), $request);

        return back()->with('warning', 'Solicitação cancelada.');
    }

    private function data(Patient $patient, ?ExamRequest $examRequest = null): array
    {
        return ['patient' => $patient, 'examRequest' => $examRequest, 'statuses' => ExamRequestStatus::cases(), 'priorities' => ExamRequestPriority::cases(), 'categories' => ExamCategory::cases(), 'catalogItems' => ExamCatalogItem::query()->active()->orderBy('name')->limit(60)->get(), 'clinicalProfile' => app(ClinicalProfileSummaryService::class)->forPatient($patient)];
    }

    private function assertPatient(Patient $patient, ExamRequest $examRequest): void
    {
        abort_unless((int) $examRequest->patient_id === (int) $patient->id, 404);
    }
}
