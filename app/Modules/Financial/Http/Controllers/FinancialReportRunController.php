<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Enums\FinancialReportType;
use App\Modules\Financial\Http\Requests\RunFinancialReportRequest;
use App\Modules\Financial\Models\FinancialReportRun;
use App\Modules\Financial\Models\FinancialReportTemplate;
use App\Modules\Financial\Services\FinancialReportRunService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FinancialReportRunController extends Controller
{
    public function store(RunFinancialReportRequest $r, FinancialReportRunService $s): RedirectResponse
    {
        $template = $r->template_id ? FinancialReportTemplate::query()->findOrFail($r->template_id) : null;
        $filters = $r->validated() + ['unit_id' => session('current_unit_id')];
        $run = $s->generate(FinancialReportType::from($r->report_type), $filters, $r->user(), $template);

        return redirect()->route('financial.reports.runs.show', $run)->with('success', 'Relatório gerado.');
    }

    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('financial_reports.view'), 403);

        return view('pages.financial.reports.runs.index', ['runs' => FinancialReportRun::query()->forCurrentUnit()->latest()->paginate(30)]);
    }

    public function show(FinancialReportRun $run): View
    {
        $this->authorize('view', $run);

        return view('pages.financial.reports.runs.show', compact('run'));
    }

    public function download(Request $r, FinancialReportRun $run, AuditLogger $audit)
    {
        $this->authorize('download', $run);
        abort_unless($run->file_path && Storage::disk('local')->exists($run->file_path), 404);
        $audit->info('financial_report.downloaded', $run, ['report_run_id' => $run->id, 'report_type' => $run->report_type->value, 'unit_id' => $run->unit_id, 'file_format' => $run->file_format?->value]);

        return Storage::disk('local')->download($run->file_path);
    }
}
