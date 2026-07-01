<?php

namespace App\Modules\Purchases\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\InventorySupplier;
use App\Modules\Purchases\Enums\SupplierQualificationStatus;
use App\Modules\Purchases\Enums\SupplierRiskLevel;
use App\Modules\Purchases\Http\Requests\StoreSupplierQualificationRequest;
use App\Modules\Purchases\Models\PurchaseSupplierQualification;
use App\Modules\Purchases\Services\SupplierQualificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierQualificationController extends Controller
{
    public function show(Request $request, InventorySupplier $supplier): View
    {
        $this->authorize('viewAny', PurchaseSupplierQualification::class);

        return view('pages.purchases.suppliers.qualification', ['supplier' => $supplier->load('qualifications'), 'statuses' => SupplierQualificationStatus::cases(), 'risks' => SupplierRiskLevel::cases()]);
    }

    public function store(StoreSupplierQualificationRequest $request, InventorySupplier $supplier, SupplierQualificationService $service): RedirectResponse
    {
        $service->qualify($supplier, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Qualificação registrada.');
    }
}
