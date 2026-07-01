<?php

namespace App\Modules\Compliance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Enums\DigitalSignatureStatus;
use App\Modules\Compliance\Enums\DigitalSignatureType;
use App\Modules\Compliance\Http\Requests\CancelDigitalSignatureRequest;
use App\Modules\Compliance\Http\Requests\PrepareDigitalSignatureRequest;
use App\Modules\Compliance\Http\Requests\RejectDigitalSignatureRequest;
use App\Modules\Compliance\Http\Requests\SignDigitalSignatureRequest;
use App\Modules\Compliance\Models\DigitalSignatureRequest;
use App\Modules\Compliance\Services\DigitalSignatureService;
use App\Modules\Compliance\Services\SignableResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DigitalSignatureController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', DigitalSignatureRequest::class);
        $signatureRequests = DigitalSignatureRequest::query()
            ->with(['patient', 'signer', 'signedDocuments'])
            ->forCurrentUnit()
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->string('signature_type')->toString(), fn ($query, string $type) => $query->where('signature_type', $type))
            ->latestFirst()
            ->paginate(15)
            ->withQueryString();

        return view('pages.compliance.digital-signatures.index', ['signatureRequests' => $signatureRequests, 'statuses' => DigitalSignatureStatus::cases(), 'types' => DigitalSignatureType::cases(), 'filters' => $request->only(['status', 'signature_type'])]);
    }

    public function create(): View
    {
        $this->authorize('create', DigitalSignatureRequest::class);

        return view('pages.compliance.digital-signatures.create', ['types' => DigitalSignatureType::cases()]);
    }

    public function store(PrepareDigitalSignatureRequest $request, DigitalSignatureService $service, SignableResolver $resolver): RedirectResponse
    {
        $this->authorize('create', DigitalSignatureRequest::class);
        $signable = $resolver->resolve($request->validated('signable_type'), $request->validated('signable_id'));
        $signatureRequest = $service->prepare($signable, $request->validated(), $request->user(), $request);

        return redirect()->route('compliance.digital-signatures.show', $signatureRequest)->with('success', 'Solicitação de assinatura preparada.');
    }

    public function show(DigitalSignatureRequest $digitalSignature): View
    {
        $this->authorize('view', $digitalSignature);

        return view('pages.compliance.digital-signatures.show', ['signatureRequest' => $digitalSignature->load('patient', 'medicalRecord', 'signer', 'requestedBy', 'signedDocuments')]);
    }

    public function sign(SignDigitalSignatureRequest $request, DigitalSignatureRequest $digitalSignature, DigitalSignatureService $service): RedirectResponse
    {
        $this->authorize('sign', $digitalSignature);
        $service->sign($digitalSignature, $request->user(), $request->validated(), $request);

        return back()->with('success', 'Registro assinado e manifesto gerado.');
    }

    public function reject(RejectDigitalSignatureRequest $request, DigitalSignatureRequest $digitalSignature, DigitalSignatureService $service): RedirectResponse
    {
        $this->authorize('reject', $digitalSignature);
        $service->reject($digitalSignature, $request->validated('reason'), $request->user(), $request);

        return back()->with('warning', 'Solicitação de assinatura rejeitada.');
    }

    public function cancel(CancelDigitalSignatureRequest $request, DigitalSignatureRequest $digitalSignature, DigitalSignatureService $service): RedirectResponse
    {
        $this->authorize('cancel', $digitalSignature);
        $service->cancel($digitalSignature, $request->validated('reason'), $request->user(), $request);

        return back()->with('warning', 'Solicitação de assinatura cancelada.');
    }
}
