<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Policies\DialysisIndicatorPolicy;
use App\Modules\Dialysis\Services\DialysisAdequacyReportService;
use Illuminate\Http\Request;

class AdequacyReportController extends Controller
{
    public function __construct(private readonly DialysisIndicatorPolicy $policy, private readonly AuditLogger $audit) {}

    public function index(Request $request, DialysisAdequacyReportService $service)
    {
        abort_unless($this->policy->viewAdequacyReport($request->user()), 403);
        $report = $service->report($request->all());

        return view('pages.dialysis.adequacy-report.index', compact('report'));
    }

    public function data(Request $request, DialysisAdequacyReportService $service)
    {
        abort_unless($this->policy->viewAdequacyReport($request->user()), 403);

        return response()->json($service->report($request->all()));
    }

    public function export(Request $request, DialysisAdequacyReportService $service)
    {
        abort_unless($this->policy->exportReport($request->user()), 403);
        $report = $service->report($request->all());
        $this->audit->info('dialysis_indicators.adequacy_report_exported', null, ['filters' => $request->all()]);

        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Paciente', 'Matrícula', 'Sessão', 'Kt/V', 'URR', 'Score', 'Status']);
        foreach ($report['patients'] as $row) {
            fputcsv($out, [$row['patient'], $row['registration'], $row['session_id'], $row['ktv'], $row['urr'], $row['score'], $row['status']]);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="adequacao-dialitica.csv"']);
    }
}
