<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Http\Requests\StoreInventoryCountRequest;
use App\Modules\Inventory\Models\InventoryCount;
use App\Modules\Inventory\Services\InventoryCountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryCountController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', InventoryCount::class);

        return view('pages.inventory.counts.index', ['counts' => InventoryCount::query()->with(['item', 'batch', 'location'])->forCurrentUnit()->latest('counted_at')->paginate(20)]);
    }

    public function store(StoreInventoryCountRequest $request, InventoryCountService $service): RedirectResponse
    {
        $this->authorize('create', InventoryCount::class);
        $service->create($request->validated(), $request->user(), $request);

        return back()->with('success', 'Contagem registrada.');
    }

    public function adjust(Request $request, InventoryCount $count, InventoryCountService $service): RedirectResponse
    {
        $this->authorize('adjust', $count);
        $request->validate(['reason' => ['required', 'string', 'min:5']]);
        $service->adjust($count, $request->user(), $request->input('reason'), $request);

        return back()->with('success', 'Divergência ajustada.');
    }
}
