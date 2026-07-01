<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Http\Requests\ReviewExamResultRequest;
use App\Modules\Clinical\Http\Requests\StoreExamResultRequest;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\ExamResultService;
use Illuminate\Http\RedirectResponse;

class ExamResultController extends Controller
{
    public function store(StoreExamResultRequest $request, Patient $patient, ExamRequest $examRequest, ExamRequestItem $item, ExamResultService $service): RedirectResponse
    {
        $this->assertItem($patient, $examRequest, $item);
        $this->authorize('createResult', $item);
        $service->storeManualResult($item, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Resultado lançado com rastreabilidade.');
    }

    public function review(ReviewExamResultRequest $request, Patient $patient, ExamRequest $examRequest, ExamRequestItem $item, ExamResultService $service): RedirectResponse
    {
        $this->assertItem($patient, $examRequest, $item);
        $this->authorize('review', $item);
        $service->review($item, $request->user(), $request);

        return back()->with('success', 'Resultado revisado.');
    }

    private function assertItem(Patient $patient, ExamRequest $examRequest, ExamRequestItem $item): void
    {
        abort_unless((int) $item->patient_id === (int) $patient->id && (int) $item->exam_request_id === (int) $examRequest->id, 404);
    }
}
