<?php

namespace App\Modules\InsuranceBilling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossAppealStatus;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGloss;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGlossAppeal;
use App\Modules\InsuranceBilling\Services\InsuranceGlossAppealService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InsuranceGlossAppealController extends Controller
{
    public function store(Request $request, InsuranceBillingGloss $gloss, InsuranceGlossAppealService $service): RedirectResponse
    {
        $service->create($gloss, $request->validate(['appeal_reason' => 'required|string'])['appeal_reason'], $request->user());

        return back()->with('success', 'Recurso criado para a glosa.');
    }

    public function submit(Request $request, InsuranceBillingGlossAppeal $appeal): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_glosses.appeal'), 403);

        $appeal->forceFill([
            'status' => InsuranceGlossAppealStatus::Submitted,
            'submitted_at' => now(),
            'submitted_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ])->save();

        return back()->with('success', 'Recurso marcado como enviado.');
    }

    public function respond(Request $request, InsuranceBillingGlossAppeal $appeal): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_glosses.resolve'), 403);

        $data = $request->validate([
            'status' => 'nullable|in:accepted,partially_accepted,rejected',
            'approved_amount' => 'nullable|numeric|min:0',
            'response_notes' => 'nullable|string',
        ]);

        $appeal->forceFill([
            'status' => InsuranceGlossAppealStatus::from($data['status'] ?? InsuranceGlossAppealStatus::Accepted->value),
            'approved_amount' => $data['approved_amount'] ?? $appeal->requested_amount,
            'responded_at' => now(),
            'response_notes' => $data['response_notes'] ?? null,
            'updated_by' => $request->user()->id,
        ])->save();

        return back()->with('success', 'Resposta do recurso registrada.');
    }
}
