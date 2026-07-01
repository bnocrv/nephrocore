<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Enums\InventoryAlertStatus;
use App\Modules\Inventory\Models\InventoryExpirationAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryExpirationAlertController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('inventory_expiration_alerts.view'), 403);

        return view('pages.inventory.safety.expiration-alerts', ['alerts' => InventoryExpirationAlert::query()->with(['item', 'batch'])->where('unit_id', session('current_unit_id'))->latest()->paginate(20)]);
    }

    public function acknowledge(Request $request, InventoryExpirationAlert $alert): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('inventory_expiration_alerts.resolve'), 403);
        $alert->update(['status' => InventoryAlertStatus::Acknowledged->value]);

        return back()->with('success', 'Alerta reconhecido.');
    }

    public function resolve(Request $request, InventoryExpirationAlert $alert): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('inventory_expiration_alerts.resolve'), 403);
        $alert->update(['status' => InventoryAlertStatus::Resolved->value, 'resolved_at' => now(), 'resolved_by' => $request->user()->id, 'resolution_notes' => $request->string('resolution_notes')->toString()]);

        return back()->with('success', 'Alerta resolvido.');
    }
}
