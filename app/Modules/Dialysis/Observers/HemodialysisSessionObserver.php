<?php

namespace App\Modules\Dialysis\Observers;

use App\Modules\Administration\Models\SystemSetting;
use App\Modules\ClinicalProtocols\Jobs\EvaluateClinicalProtocolsJob;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\IndicatorCalculationTrigger;
use App\Modules\Dialysis\Jobs\CalculateSessionIndicatorsJob;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Sus\Services\SusApacService;

class HemodialysisSessionObserver
{
    public function updated(HemodialysisSession $session): void
    {
        $completedNow = $session->wasChanged('status') && $session->status === HemodialysisSessionStatus::Completed->value;

        if ($completedNow) {
            app(SusApacService::class)->captureCompletedSession($session);
        }

        if (! $this->autoCalculate()) {
            return;
        }

        $postWeightChanged = $session->wasChanged('post_weight') && $session->post_weight !== null;

        if ($completedNow || $postWeightChanged) {
            CalculateSessionIndicatorsJob::dispatch($session->id, $completedNow ? IndicatorCalculationTrigger::OnSessionClose->value : IndicatorCalculationTrigger::Automatic->value);
        }

        if ($completedNow && $this->autoEvaluateProtocols()) {
            EvaluateClinicalProtocolsJob::dispatch(null, $session->id);
        }

    }

    private function autoCalculate(): bool
    {
        return filter_var(SystemSetting::query()->where('key', 'dialysis_indicators_auto_calculate_on_close')->value('value') ?? true, FILTER_VALIDATE_BOOLEAN);
    }

    private function autoEvaluateProtocols(): bool
    {
        return filter_var(SystemSetting::query()->where('key', 'clinical_protocols_auto_evaluate')->value('value') ?? true, FILTER_VALIDATE_BOOLEAN);
    }
}
