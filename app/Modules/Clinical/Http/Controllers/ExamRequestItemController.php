<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Http\Requests\StoreExamRequestItemRequest;
use App\Modules\Clinical\Http\Requests\UpdateExamRequestItemRequest;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\ExamRequestItemService;
use Illuminate\Http\RedirectResponse;

class ExamRequestItemController extends Controller
{
    public function store(StoreExamRequestItemRequest $request, Patient $patient, ExamRequest $examRequest, ExamRequestItemService $service): RedirectResponse
    {
        $this->assertPatient($patient, $examRequest);
        $this->authorize('update', $examRequest);
        $service->add($examRequest, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Exame adicionado à solicitação.');
    }

    public function update(UpdateExamRequestItemRequest $request, Patient $patient, ExamRequest $examRequest, ExamRequestItem $item, ExamRequestItemService $service): RedirectResponse
    {
        $this->assertItem($patient, $examRequest, $item);
        $this->authorize('update', $item);
        $service->update($item, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Item de exame atualizado.');
    }

    private function assertPatient(Patient $patient, ExamRequest $examRequest): void
    {
        abort_unless((int) $examRequest->patient_id === (int) $patient->id, 404);
    }

    private function assertItem(Patient $patient, ExamRequest $examRequest, ExamRequestItem $item): void
    {
        abort_unless((int) $item->patient_id === (int) $patient->id && (int) $item->exam_request_id === (int) $examRequest->id, 404);
    }
}
