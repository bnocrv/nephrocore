<?php

namespace App\Modules\Purchases\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Purchases\Http\Requests\StorePurchaseReceiptRequest;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Models\PurchaseOrderReceipt;
use App\Modules\Purchases\Services\PurchaseReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PurchaseReceiptController extends Controller
{
    public function create(PurchaseOrder $order): View
    {
        $this->authorize('create', PurchaseOrderReceipt::class);

        return view('pages.purchases.receipts.create', ['order' => $order->load(['supplier', 'items.item'])]);
    }

    public function store(StorePurchaseReceiptRequest $request, PurchaseOrder $order, PurchaseReceiptService $service): RedirectResponse
    {
        $receipt = $service->create($order, $request->validated(), $request->user(), $request);

        return redirect()->route('purchases.receipts.show', $receipt)->with('success', 'Recebimento lançado.');
    }

    public function show(PurchaseOrderReceipt $receipt): View
    {
        $this->authorize('view', $receipt);

        return view('pages.purchases.receipts.show', ['receipt' => $receipt->load(['order.supplier', 'receiptItems.item', 'receiptItems.batch'])]);
    }
}
