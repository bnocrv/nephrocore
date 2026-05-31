<?php

namespace Tests\Unit\Dialysis;

use App\Modules\Dialysis\Services\Calculators\KtvUrrCalculator;
use PHPUnit\Framework\TestCase;

class UrCalculatorCompatibilityTest extends TestCase
{
    public function test_filter_alias_for_urr_calculator(): void
    {
        $this->assertSame(68.89, (new KtvUrrCalculator())->calculateUrr(90, 28));
    }
}
