<?php

namespace App\Modules\Dialysis\Jobs;

use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Services\DialysisIndicatorAlertService;
use App\Modules\Dialysis\Services\PatientDialysisTrendService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RecalculatePatientTrendJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $patientId)
    {
        $this->onQueue('dialysis-indicators');
    }

    public function handle(PatientDialysisTrendService $service, DialysisIndicatorAlertService $alerts): void
    {
        $patient = Patient::query()->find($this->patientId);
        if (! $patient) {
            return;
        }

        foreach ($service->calculateAllTrends($patient) as $trend) {
            $alerts->analyzeTrend($trend);
        }
    }
}
