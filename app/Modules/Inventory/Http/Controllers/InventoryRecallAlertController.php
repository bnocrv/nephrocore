<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\InventoryRecallAlert;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryRecallAlertController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('inventory_recall_alerts.view'), 403);

        return view('pages.inventory.safety.recall-alerts', ['alerts' => InventoryRecallAlert::query()->with(['item', 'batch', 'recall'])->where('unit_id', session('current_unit_id'))->latest()->paginate(20)]);
    }
}
