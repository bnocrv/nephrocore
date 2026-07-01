<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Http\Requests\UploadExamResultAttachmentRequest;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Clinical\Models\ExamResultAttachment;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\ExamResultAttachmentService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamResultAttachmentController extends Controller
{
    public function store(UploadExamResultAttachmentRequest $request, Patient $patient, ExamRequest $examRequest, ExamResultAttachmentService $service): RedirectResponse
    {
        $this->assertPatient($patient, $examRequest);
        $this->authorize('upload', [ExamResultAttachment::class, $examRequest]);
        $item = $request->filled('exam_request_item_id') ? ExamRequestItem::query()->where('exam_request_id', $examRequest->id)->findOrFail($request->integer('exam_request_item_id')) : null;
        $service->upload($examRequest, $request->file('file'), $request->validated(), $request->user(), $request, $item);

        return back()->with('success', 'Anexo enviado com segurança.');
    }

    public function download(Patient $patient, ExamRequest $examRequest, ExamResultAttachment $attachment, ExamResultAttachmentService $service): StreamedResponse
    {
        $this->assertAttachment($patient, $examRequest, $attachment);
        $this->authorize('download', $attachment);

        return $service->download($attachment, auth()->user(), request());
    }

    private function assertPatient(Patient $patient, ExamRequest $examRequest): void
    {
        abort_unless((int) $examRequest->patient_id === (int) $patient->id, 404);
    }

    private function assertAttachment(Patient $patient, ExamRequest $examRequest, ExamResultAttachment $attachment): void
    {
        abort_unless((int) $attachment->patient_id === (int) $patient->id && (int) $attachment->exam_request_id === (int) $examRequest->id, 404);
    }
}
