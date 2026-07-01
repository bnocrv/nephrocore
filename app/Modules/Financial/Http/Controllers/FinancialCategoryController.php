<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Models\FinancialCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialCategoryController extends Controller
{
    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('financial.view'), 403);

        return view('pages.financial.categories.index', ['categories' => FinancialCategory::query()->with('parent')->forCurrentUnit()->orWhereNull('unit_id')->orderBy('name')->paginate(20)]);
    }
}
