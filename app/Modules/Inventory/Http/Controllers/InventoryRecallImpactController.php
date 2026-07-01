<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Services\InventoryRecallImpactService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryRecallImpactController extends Controller
{
    public function impact(Request $request, InventoryBatchRecall $recall, InventoryRecallImpactService $service): View
    {
        abort_unless($request->user()->hasPermission('inventory_recall_alerts.view'), 403);

        return view('pages.inventory.safety.recall-impact', $service->recallImpact($recall));
    }

    public function patients(Request $request, InventoryBatchRecall $recall, InventoryRecallImpactService $service): View
    {
        abort_unless($request->user()->hasPermission('inventory_recall_alerts.patient_exposure'), 403);

        return view('pages.inventory.safety.recall-impact', $service->recallImpact($recall) + ['focus' => 'patients']);
    }

    public function sessions(Request $request, InventoryBatchRecall $recall, InventoryRecallImpactService $service): View
    {
        abort_unless($request->user()->hasPermission('inventory_recall_alerts.patient_exposure'), 403);

        return view('pages.inventory.safety.recall-impact', $service->recallImpact($recall) + ['focus' => 'sessions']);
    }
}
