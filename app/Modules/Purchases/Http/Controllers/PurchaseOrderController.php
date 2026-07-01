<?php

namespace App\Modules\Purchases\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventorySupplier;
use App\Modules\Purchases\Enums\PurchaseOrderPriority;
use App\Modules\Purchases\Enums\PurchaseOrderStatus;
use App\Modules\Purchases\Enums\PurchaseType;
use App\Modules\Purchases\Http\Requests\StorePurchaseOrderRequest;
use App\Modules\Purchases\Http\Requests\UpdatePurchaseOrderRequest;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Services\PurchaseOrderApprovalService;
use App\Modules\Purchases\Services\PurchaseOrderService;
use App\Modules\Purchases\Services\PurchaseSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(Request $request, PurchaseSearchService $search): View
    {
        $this->authorize('viewAny', PurchaseOrder::class);

        return view('pages.purchases.orders.index', ['orders' => $search->orders($request->all()), 'statuses' => PurchaseOrderStatus::cases()]);
    }

    public function create(): View
    {
        $this->authorize('create', PurchaseOrder::class);

        return view('pages.purchases.orders.create', $this->form());
    }

    public function store(StorePurchaseOrderRequest $request, PurchaseOrderService $service): RedirectResponse
    {
        $order = $service->create($request->validated(), $request->user(), $request);

        return redirect()->route('purchases.orders.show', $order)->with('success', 'Pedido de compra criado.');
    }

    public function show(PurchaseOrder $order): View
    {
        $this->authorize('view', $order);

        return view('pages.purchases.orders.show', ['order' => $order->load(['supplier', 'items.item', 'receipts.receiptItems.item'])]);
    }

    public function edit(PurchaseOrder $order): View
    {
        $this->authorize('update', $order);

        return view('pages.purchases.orders.edit', $this->form() + ['order' => $order->load('items.item')]);
    }

    public function update(UpdatePurchaseOrderRequest $request, PurchaseOrder $order, PurchaseOrderService $service): RedirectResponse
    {
        $this->authorize('update', $order);
        $service->update($order, $request->validated(), $request->user(), $request);

        return redirect()->route('purchases.orders.show', $order)->with('success', 'Pedido atualizado.');
    }

    public function submitApproval(Request $request, PurchaseOrder $order, PurchaseOrderService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('purchase_orders.submit_approval'), 403);
        $service->submit($order, $request->user(), $request);

        return back()->with('success', 'Pedido enviado para aprovação.');
    }

    public function approve(Request $request, PurchaseOrder $order, PurchaseOrderApprovalService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('purchase_orders.approve'), 403);
        $service->approve($order, $request->user(), $request);

        return back()->with('success', 'Pedido aprovado.');
    }

    public function cancel(Request $request, PurchaseOrder $order, PurchaseOrderService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('purchase_orders.cancel'), 403);
        $service->cancel($order, $request->user(), $request->string('reason')->toString(), $request);

        return back()->with('success', 'Pedido cancelado.');
    }

    public function close(Request $request, PurchaseOrder $order, PurchaseOrderService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('purchase_orders.close'), 403);
        $service->close($order, $request->user(), $request);

        return back()->with('success', 'Pedido encerrado.');
    }

    private function form(): array
    {
        return [
            'suppliers' => InventorySupplier::query()->active()->orderBy('legal_name')->get(),
            'items' => InventoryItem::query()->forCurrentUnit()->active()->orderBy('name')->get(),
            'priorities' => PurchaseOrderPriority::cases(),
            'types' => PurchaseType::cases(),
        ];
    }
}
