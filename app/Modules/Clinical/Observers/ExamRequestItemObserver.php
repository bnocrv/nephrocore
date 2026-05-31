<?php

namespace App\Modules\Clinical\Observers;

use App\Modules\Administration\Models\SystemSetting;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\ClinicalProtocols\Jobs\GenerateClinicalRecommendationsJob;

class ExamRequestItemObserver
{
    public function saved(ExamRequestItem $item): void
    {
        if (! $this->autoEvaluate() || ! $item->patient_id) {
            return;
        }

        $hasNewResult = $item->wasChanged('result_value') || $item->wasChanged('result_text') || $item->wasChanged('resulted_at') || $item->wasRecentlyCreated;

        if ($hasNewResult && ($item->result_value !== null || $item->result_text !== null || $item->resulted_at !== null)) {
            GenerateClinicalRecommendationsJob::dispatch($item->patient_id);
        }
    }

    private function autoEvaluate(): bool
    {
        return filter_var(SystemSetting::query()->where('key', 'clinical_protocols_auto_evaluate')->value('value') ?? true, FILTER_VALIDATE_BOOLEAN);
    }
}
