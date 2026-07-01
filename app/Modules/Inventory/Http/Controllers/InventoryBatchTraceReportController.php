<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Http\Requests\GenerateInventoryBatchTraceReportRequest;
use App\Modules\Inventory\Models\InventoryBatchTraceReport;
use App\Modules\Inventory\Services\InventoryBatchTraceReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryBatchTraceReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', InventoryBatchTraceReport::class);

        return view('pages.inventory.traceability.reports', ['reports' => InventoryBatchTraceReport::query()->with(['batch.item', 'generatedBy'])->forCurrentUnit()->latest('generated_at')->paginate(20)]);
    }

    public function generate(GenerateInventoryBatchTraceReportRequest $request, InventoryBatchTraceReportService $service): RedirectResponse
    {
        $report = $service->generate($request->validated() + ['unit_id' => session('current_unit_id')], $request->user(), $request);

        return redirect()->route('inventory.traceability.reports')->with('success', 'Relatório '.$report->title.' gerado.');
    }
}
