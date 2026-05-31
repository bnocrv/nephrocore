<?php

namespace Tests\Unit\Dialysis;

use App\Modules\Dialysis\Services\Calculators\KtvDaugirdasCalculator;
use PHPUnit\Framework\TestCase;

class KtvDaugirdasCalculatorTest extends TestCase
{
    public function test_calculates_reference_case(): void
    {
        $calculator = new KtvDaugirdasCalculator();

        $this->assertSame(1.38, $calculator->calculate(90, 28, 4.0, 2.5, 70));
    }

    public function test_partial_or_invalid_inputs_return_null(): void
    {
        $calculator = new KtvDaugirdasCalculator();

        $this->assertNull($calculator->calculate(0, 28, 4, 2.5, 70));
        $this->assertNull($calculator->calculate(90, 95, 4, 2.5, 70));
        $this->assertSame(['postBun'], $calculator->getMissingInputs(['preBun' => 90, 'sessionHours' => 4, 'ufLiters' => 2.5, 'postWeightKg' => 70]));
    }

    public function test_adequacy_minimum_is_kdoqi_default(): void
    {
        $this->assertSame(1.2, (new KtvDaugirdasCalculator())->getMinimumAdequacy());
    }
}
