<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Services\InventoryAlertService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryAlertController extends Controller
{
    public function index(Request $request, InventoryAlertService $alerts): View
    {
        abort_unless($request->user()->hasPermission('inventory_alerts.view') || $request->user()->hasPermission('inventory.view'), 403);

        return view('pages.inventory.alerts.index', ['alerts' => collect($alerts->alerts(session('current_unit_id')))->flatten(1)->values()]);
    }
}
