<?php

namespace Tests\Unit\Dialysis;

use App\Modules\Dialysis\Services\Calculators\UfCalculator;
use PHPUnit\Framework\TestCase;

class UfCalculatorTest extends TestCase
{
    public function test_calculates_uf_total_and_rate(): void
    {
        $calculator = new UfCalculator();

        $this->assertSame(2500.0, $calculator->calculateUfTotal(72.5, 70.0));
        $this->assertSame(625.0, $calculator->calculateUfRate(2500, 240));
        $this->assertSame(100.0, $calculator->calculateAchievementPercent(2500, 2500));
    }

    public function test_safety_limit(): void
    {
        $calculator = new UfCalculator();

        $this->assertTrue($calculator->isUfRateSafe(900, 70));
        $this->assertFalse($calculator->isUfRateSafe(1000, 70));
        $this->assertNull($calculator->calculateUfTotal(70, 72));
    }
}
