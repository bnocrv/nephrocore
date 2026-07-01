<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Http\Requests\StoreInventoryTransferRequest;
use App\Modules\Inventory\Models\InventoryTransferRequest;
use App\Modules\Inventory\Services\InventorySearchService;
use App\Modules\Inventory\Services\InventoryTransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryTransferController extends Controller
{
    public function index(Request $request, InventorySearchService $search): View
    {
        $this->authorize('viewAny', InventoryTransferRequest::class);

        return view('pages.inventory.transfers.index', ['transfers' => $search->transfers($request->all())]);
    }

    public function store(StoreInventoryTransferRequest $request, InventoryTransferService $service): RedirectResponse
    {
        $this->authorize('request', InventoryTransferRequest::class);
        $service->request($request->validated(), $request->user(), $request);

        return back()->with('success', 'Transferência solicitada.');
    }

    public function approve(Request $request, InventoryTransferRequest $transfer, InventoryTransferService $service): RedirectResponse
    {
        $this->authorize('approve', $transfer);
        $service->approve($transfer, $request->user(), $request->float('approved_quantity') ?: null, $request);

        return back()->with('success', 'Transferência aprovada.');
    }

    public function reject(Request $request, InventoryTransferRequest $transfer, InventoryTransferService $service): RedirectResponse
    {
        $this->authorize('approve', $transfer);
        $service->reject($transfer, $request->user(), $request->input('notes'));

        return back()->with('warning', 'Transferência rejeitada.');
    }

    public function complete(Request $request, InventoryTransferRequest $transfer, InventoryTransferService $service): RedirectResponse
    {
        $this->authorize('complete', $transfer);
        $service->complete($transfer, $request->user(), $request);

        return back()->with('success', 'Transferência concluída.');
    }

    public function cancel(Request $request, InventoryTransferRequest $transfer, InventoryTransferService $service): RedirectResponse
    {
        $this->authorize('complete', $transfer);
        $service->cancel($transfer, $request->user());

        return back()->with('warning', 'Transferência cancelada.');
    }
}
