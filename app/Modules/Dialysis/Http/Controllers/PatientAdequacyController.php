<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Models\DialysisSessionIndicator;
use App\Modules\Dialysis\Models\PatientDialysisTrend;
use App\Modules\Dialysis\Policies\DialysisIndicatorPolicy;
use App\Modules\Dialysis\Services\PatientDialysisTrendService;

class PatientAdequacyController extends Controller
{
    public function __construct(private readonly DialysisIndicatorPolicy $policy, private readonly AuditLogger $audit) {}

    public function adequacy(Patient $patient, PatientDialysisTrendService $trends)
    {
        abort_unless($this->policy->viewTrends(request()->user(), $patient), 403);
        $latestTrend = $trends->getTrendForPatient((string) $patient->id, 'last_6_sessions') ?? $trends->calculateTrend($patient, 'last_6_sessions');
        $indicators = DialysisSessionIndicator::query()->with('session')->where('patient_id', $patient->id)->latest('calculated_at')->limit(12)->get();
        $this->audit->info('dialysis_indicators.patient_adequacy_accessed', $patient, ['patient_id' => $patient->id]);

        return view('pages.dialysis.patients.adequacy', compact('patient', 'latestTrend', 'indicators'));
    }

    public function trends(Patient $patient, PatientDialysisTrendService $service)
    {
        abort_unless($this->policy->viewTrends(request()->user(), $patient), 403);
        $trends = collect($service->calculateAllTrends($patient));

        return view('pages.dialysis.patients.trends', compact('patient', 'trends'));
    }
}
