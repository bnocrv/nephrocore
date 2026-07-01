<?php

namespace App\Modules\InsuranceBilling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InsuranceBilling\Models\InsuranceBillingExport;

class InsuranceBillingExportController extends Controller
{
    public function index()
    {
        return view('pages.insurance-billing.exports.index', ['exports' => InsuranceBillingExport::query()->forCurrentUnit()->latest()->paginate()]);
    }

    public function show(InsuranceBillingExport $export)
    {
        return view('pages.insurance-billing.exports.show', compact('export'));
    }
}
