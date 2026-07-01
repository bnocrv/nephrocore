<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Enums\FinancialReportType;
use App\Modules\Financial\Models\FinancialReportRun;
use App\Modules\Financial\Models\FinancialReportTemplate;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialReportController extends Controller
{
    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('financial_reports.view'), 403);

        return view('pages.financial.reports.index', ['types' => FinancialReportType::cases(), 'templates' => FinancialReportTemplate::query()->forCurrentUnit()->orWhereNull('unit_id')->where('active', true)->orderBy('sort_order')->get(), 'runs' => FinancialReportRun::query()->forCurrentUnit()->latest()->limit(10)->get()]);
    }

    public function run(Request $r): View
    {
        abort_unless($r->user()->hasPermission('financial_reports.generate'), 403);

        return view('pages.financial.reports.run', ['types' => FinancialReportType::cases(), 'templates' => FinancialReportTemplate::query()->forCurrentUnit()->orWhereNull('unit_id')->where('active', true)->get()]);
    }
}
