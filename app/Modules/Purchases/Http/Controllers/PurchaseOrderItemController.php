<?php

namespace App\Modules\Purchases\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Purchases\Http\Requests\StorePurchaseOrderItemRequest;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Models\PurchaseOrderItem;
use App\Modules\Purchases\Services\PurchaseOrderItemService;
use Illuminate\Http\RedirectResponse;

class PurchaseOrderItemController extends Controller
{
    public function store(StorePurchaseOrderItemRequest $request, PurchaseOrder $order, PurchaseOrderItemService $service): RedirectResponse
    {
        $service->add($order, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Item adicionado.');
    }

    public function update(StorePurchaseOrderItemRequest $request, PurchaseOrder $order, PurchaseOrderItem $item, PurchaseOrderItemService $service): RedirectResponse
    {
        abort_unless((int) $item->purchase_order_id === (int) $order->id, 404);
        $service->update($item, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Item atualizado.');
    }
}
