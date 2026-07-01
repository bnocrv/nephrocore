<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Enums\InventoryBatchRecallSeverity;
use App\Modules\Inventory\Enums\InventoryBatchRecallStatus;
use App\Modules\Inventory\Enums\InventoryBatchRecallType;
use App\Modules\Inventory\Http\Requests\StoreInventoryBatchRecallRequest;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Models\InventorySupplier;
use App\Modules\Inventory\Services\InventoryBatchRecallService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryBatchRecallController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', InventoryBatchRecall::class);

        return view('pages.inventory.recalls.index', ['recalls' => InventoryBatchRecall::query()->withCount('recallItems')->forCurrentUnit()->latest()->paginate(20)]);
    }

    public function create(): View
    {
        $this->authorize('create', InventoryBatchRecall::class);

        return view('pages.inventory.recalls.create', $this->form());
    }

    public function store(StoreInventoryBatchRecallRequest $request, InventoryBatchRecallService $service): RedirectResponse
    {
        $recall = $service->create($request->validated() + ['unit_id' => session('current_unit_id')], $request->user(), $request);

        return redirect()->route('inventory.recalls.show', $recall)->with('success', 'Recall aberto.');
    }

    public function show(InventoryBatchRecall $recall): View
    {
        $this->authorize('view', $recall);

        return view('pages.inventory.recalls.show', ['recall' => $recall->load(['supplier', 'recallItems.batch.item', 'recallItems.batch.location'])]);
    }

    public function edit(InventoryBatchRecall $recall): View
    {
        $this->authorize('update', $recall);

        return view('pages.inventory.recalls.edit', $this->form() + ['recall' => $recall]);
    }

    public function update(StoreInventoryBatchRecallRequest $request, InventoryBatchRecall $recall, InventoryBatchRecallService $service): RedirectResponse
    {
        $this->authorize('update', $recall);
        $service->update($recall, $request->validated(), $request->user(), $request);

        return redirect()->route('inventory.recalls.show', $recall)->with('success', 'Recall atualizado.');
    }

    public function close(Request $request, InventoryBatchRecall $recall, InventoryBatchRecallService $service): RedirectResponse
    {
        $this->authorize('close', $recall);
        $service->close($recall, $request->user(), $request->string('closure_notes')->toString(), $request);

        return back()->with('success', 'Recall encerrado.');
    }

    private function form(): array
    {
        return ['suppliers' => InventorySupplier::query()->active()->orderBy('legal_name')->get(), 'types' => InventoryBatchRecallType::cases(), 'severities' => InventoryBatchRecallSeverity::cases(), 'statuses' => InventoryBatchRecallStatus::cases()];
    }
}
