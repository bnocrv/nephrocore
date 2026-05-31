<?php

namespace App\Modules\Dialysis\ValueObjects;

use App\Modules\Dialysis\Enums\DialysisAdequacyStatus;

readonly class AdequacyScoreResult
{
    public function __construct(
        public ?float $ktvDaugirdas,
        public ?float $ktvUrr,
        public ?float $urrPercent,
        public ?float $ufAchieved,
        public ?float $ufPrescribed,
        public ?float $ufRate,
        public ?float $timeEfficiency,
        public ?float $adequacyScore,
        public DialysisAdequacyStatus $overallStatus,
        public array $warnings,
        public int $deviationsCount,
        public array $formulaUsed,
        public ?float $dataCompletenessPercent,
    ) {}

    public function toArray(): array
    {
        return [
            'ktv_daugirdas' => $this->ktvDaugirdas,
            'ktv_urr' => $this->ktvUrr,
            'urr_percent' => $this->urrPercent,
            'uf_achieved' => $this->ufAchieved,
            'uf_prescribed' => $this->ufPrescribed,
            'uf_rate' => $this->ufRate,
            'time_efficiency' => $this->timeEfficiency,
            'adequacy_score' => $this->adequacyScore,
            'overall_status' => $this->overallStatus->value,
            'warnings' => $this->warnings,
            'deviations_count' => $this->deviationsCount,
            'formula_used' => $this->formulaUsed,
            'data_completeness_percent' => $this->dataCompletenessPercent,
        ];
    }
}
