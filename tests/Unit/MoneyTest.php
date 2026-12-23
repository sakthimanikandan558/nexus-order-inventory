<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_decimal_conversion_is_exact(): void
    {
        $this->assertSame(5025, Money::toMinor('50.25'));
        $this->assertSame(0, Money::toMinor('0'));
        $this->assertSame(10, Money::toMinor('0.1'));
        $this->assertSame('50.25', Money::format(5025));
        $this->assertSame('0.05', Money::format(5));
    }

    public function test_tax_is_rounded_half_up_to_minor_units(): void
    {
        $this->assertSame(800, Money::tax(10000, 800));
        $this->assertSame(1, Money::tax(10, 500));
        $this->assertSame(0, Money::tax(9, 500));
    }
}
