<?php

namespace Tests\Unit\Dialysis;

use App\Modules\Dialysis\Services\Calculators\KtvUrrCalculator;
use PHPUnit\Framework\TestCase;

class UrrCalculatorTest extends TestCase
{
    public function test_ur_calculator_calculates_urr_and_estimated_ktv(): void
    {
        $calculator = new KtvUrrCalculator();

        $this->assertSame(68.89, $calculator->calculateUrr(90, 28));
        $this->assertSame(0.331, $calculator->estimateKtvFromUrr(68.89));
    }

    public function test_adequacy_and_invalid_inputs(): void
    {
        $calculator = new KtvUrrCalculator();

        $this->assertTrue($calculator->isAdequateUrr(65));
        $this->assertFalse($calculator->isAdequateUrr(60));
        $this->assertNull($calculator->calculateUrr(90, 91));
    }
}
