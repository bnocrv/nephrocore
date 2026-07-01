<?php

namespace App\Modules\InsuranceBilling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingGuideItemStatus;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGuide;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGuideItem;
use App\Modules\InsuranceBilling\Services\InsuranceBillingGuideItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InsuranceBillingGuideItemController extends Controller
{
    public function store(Request $request, InsuranceBillingGuide $guide, InsuranceBillingGuideItemService $service): RedirectResponse
    {
        $service->add($guide, $request->validate([
            'procedure_code' => 'required|string',
            'procedure_name' => 'required|string',
            'quantity' => 'required|numeric|min:0.001',
            'unit_amount' => 'nullable|numeric|min:0',
        ]), $request->user());

        return back()->with('success', 'Item adicionado à guia.');
    }

    public function update(Request $request, InsuranceBillingGuide $guide, InsuranceBillingGuideItem $item): RedirectResponse
    {
        abort_unless($item->guide_id === $guide->id, 404);
        abort_unless($request->user()->hasPermission('insurance_billing_guides.update'), 403);

        $data = $request->validate([
            'procedure_code' => 'required|string|max:80',
            'procedure_name' => 'required|string|max:255',
            'quantity' => 'required|numeric|min:0.001',
            'unit_amount' => 'nullable|numeric|min:0',
        ]);

        $quantity = (float) $data['quantity'];
        $unitAmount = (float) ($data['unit_amount'] ?? 0);

        $item->update($data + [
            'total_amount' => $quantity * $unitAmount,
            'updated_by' => $request->user()->id,
        ]);

        $guide->forceFill(['total_amount' => $guide->items()->sum('total_amount')])->save();

        return back()->with('success', 'Item atualizado.');
    }

    public function cancel(Request $request, InsuranceBillingGuide $guide, InsuranceBillingGuideItem $item): RedirectResponse
    {
        abort_unless($item->guide_id === $guide->id, 404);
        abort_unless($request->user()->hasPermission('insurance_billing_guides.cancel'), 403);

        $item->forceFill([
            'status' => InsuranceBillingGuideItemStatus::Cancelled,
            'metadata' => array_filter(($item->metadata ?? []) + ['cancellation_reason' => $request->input('reason') ?: 'Cancelado pela operação.']),
            'updated_by' => $request->user()->id,
        ])->save();

        return back()->with('success', 'Item cancelado.');
    }
}
