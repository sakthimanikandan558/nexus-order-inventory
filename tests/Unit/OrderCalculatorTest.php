<?php

namespace Tests\Unit;

use App\Services\OrderCalculator;
use PHPUnit\Framework\TestCase;

class OrderCalculatorTest extends TestCase
{
    public function test_calculates_order_from_multiple_products(): void
    {
        $bill = (new OrderCalculator())->calculate([
            ['product_id' => 1, 'quantity' => 2, 'unit_price' => '50.00', 'tax_percentage' => '8.00'],
            ['product_id' => 2, 'quantity' => 5, 'unit_price' => '10.00', 'tax_percentage' => '8.00'],
        ], '200.00');

        $this->assertSame('150.00', $bill['subtotal']);
        $this->assertSame('12.00', $bill['tax_amount']);
        $this->assertSame('162.00', $bill['grand_total']);
        $this->assertSame('38.00', $bill['change_amount']);
    }

    public function test_tax_rounding_and_optional_payment(): void
    {
        $bill = (new OrderCalculator())->calculate([
            ['product_id' => 1, 'quantity' => 1, 'unit_price' => '0.10', 'tax_percentage' => '5.00'],
        ]);

        $this->assertSame('0.01', $bill['tax_amount']);
        $this->assertSame('0.11', $bill['grand_total']);
        $this->assertNull($bill['amount_received']);
        $this->assertNull($bill['change_amount']);
    }
}
