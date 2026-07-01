<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Services\InventoryDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryDashboardController extends Controller
{
    public function __invoke(Request $request, InventoryDashboardService $dashboard): View
    {
        abort_unless($request->user()->hasPermission('inventory.dashboard') || $request->user()->hasPermission('inventory.view'), 403);

        return view('pages.inventory.dashboard', $dashboard->dashboard(session('current_unit_id')));
    }
}
