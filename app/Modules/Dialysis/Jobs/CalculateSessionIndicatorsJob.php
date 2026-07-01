<?php

namespace App\Modules\Dialysis\Jobs;

use App\Modules\Dialysis\Enums\IndicatorCalculationTrigger;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Services\DialysisIndicatorAlertService;
use App\Modules\Dialysis\Services\DialysisIndicatorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CalculateSessionIndicatorsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $sessionId, public string $trigger = IndicatorCalculationTrigger::Automatic->value, public array $inputs = [])
    {
        $this->onQueue('dialysis-indicators');
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(DialysisIndicatorService $service, DialysisIndicatorAlertService $alerts): void
    {
        $session = HemodialysisSession::query()->with(['patient', 'dialysisPrescription', 'indicator', 'latestLiveSnapshot', 'measurements'])->find($this->sessionId);
        if (! $session) {
            return;
        }

        $indicator = $service->calculateForSession($session, $this->inputs + ['calculated_by' => $this->trigger]);
        $alerts->analyze($indicator);
        RecalculatePatientTrendJob::dispatch($session->patient_id);
    }

    public function failed(\Throwable $exception): void
    {
        Log::warning('Falha ao calcular indicadores dialíticos.', ['session_id' => $this->sessionId, 'message' => $exception->getMessage()]);
    }
}
