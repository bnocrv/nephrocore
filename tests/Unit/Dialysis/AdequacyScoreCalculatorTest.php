<?php

namespace Tests\Unit\Dialysis;

use App\Modules\Dialysis\Enums\DialysisAdequacyStatus;
use App\Modules\Dialysis\Services\Calculators\AdequacyScoreCalculator;
use PHPUnit\Framework\TestCase;

class AdequacyScoreCalculatorTest extends TestCase
{
    public function test_adequate_score(): void
    {
        $result = (new AdequacyScoreCalculator())->calculate(['ktv_daugirdas' => 1.4, 'urr_percent' => 70, 'uf_achievement_percent' => 100, 'time_efficiency' => 100, 'ktv_target' => 1.2]);

        $this->assertSame(DialysisAdequacyStatus::Adequate, $result->overallStatus);
        $this->assertGreaterThanOrEqual(95, $result->adequacyScore);
    }

    public function test_inadequate_and_partial_scores(): void
    {
        $calculator = new AdequacyScoreCalculator();

        $this->assertSame(DialysisAdequacyStatus::Inadequate, $calculator->calculate(['ktv_daugirdas' => 0.8, 'urr_percent' => 48, 'time_efficiency' => 85])->overallStatus);
        $this->assertSame(DialysisAdequacyStatus::Partial, $calculator->calculate(['uf_achievement_percent' => 100, 'time_efficiency' => 95])->overallStatus);
    }

    public function test_warnings(): void
    {
        $warnings = (new AdequacyScoreCalculator())->applyKdoqiRules(['ktv_daugirdas' => 1.0, 'urr_percent' => 60, 'uf_rate_safe' => false]);

        $this->assertCount(3, $warnings);
    }
}
