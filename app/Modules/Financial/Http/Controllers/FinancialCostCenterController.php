<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Models\FinancialCostCenter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialCostCenterController extends Controller
{
    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('financial.view'), 403);

        return view('pages.financial.cost-centers.index', ['costCenters' => FinancialCostCenter::query()->forCurrentUnit()->orWhereNull('unit_id')->orderBy('name')->paginate(20)]);
    }
}
