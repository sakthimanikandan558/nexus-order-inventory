<?php

namespace App\Services;

use App\Support\Money;
use Illuminate\Validation\ValidationException;

/**
 * Calculates an order from server-authoritative prices and merged quantities.
 * Performs no queries, writes, stock updates or queue operations.
 */
final class OrderCalculator
{
    /**
     * @param array<int, array{product_id:int, quantity:int, unit_price:string, tax_percentage:string}> $items
     * @return array{lines:array, subtotal:string, tax_amount:string, grand_total:string, amount_received:?string, change_amount:?string}
     */
    public function calculate(array $items, string|int|float|null $amountReceived = null): array
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => ['At least one product is required.'],
            ]);
        }

        $lines = [];
        $subtotal = 0;
        $tax = 0;

        foreach ($items as $item) {
            $quantity = $item['quantity'];

            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    'items' => ['Product quantity must be greater than zero.'],
                ]);
            }

            $unitPrice = Money::toMinor($item['unit_price']);
            $taxBasisPoints = Money::toMinor($item['tax_percentage']);

            if ($taxBasisPoints > 10_000 || $unitPrice > intdiv(Money::MAX_MINOR, $quantity)) {
                $this->totalTooLarge();
            }

            $lineSubtotal = $unitPrice * $quantity;
            $lineTax = Money::tax($lineSubtotal, $taxBasisPoints);
            $lineTotal = $lineSubtotal + $lineTax;

            if ($lineTotal > Money::MAX_MINOR
                || $subtotal + $tax + $lineTotal > Money::MAX_MINOR) {
                $this->totalTooLarge();
            }

            $subtotal += $lineSubtotal;
            $tax += $lineTax;

            $lines[] = [
                'product_id' => $item['product_id'],
                'quantity' => $quantity,
                'unit_price' => Money::format($unitPrice),
                'tax_percentage' => Money::format($taxBasisPoints),
                'subtotal' => Money::format($lineSubtotal),
                'tax_amount' => Money::format($lineTax),
                'line_total' => Money::format($lineTotal),
            ];
        }

        $grandTotal = $subtotal + $tax;
        $received = $amountReceived === null ? null : Money::toMinor($amountReceived);

        if ($received !== null && ($received < $grandTotal || $received > Money::MAX_MINOR)) {
            throw ValidationException::withMessages([
                'amount_received' => ['Amount received must be at least the grand total and within the supported range.'],
            ]);
        }

        return [
            'lines' => $lines,
            'subtotal' => Money::format($subtotal),
            'tax_amount' => Money::format($tax),
            'grand_total' => Money::format($grandTotal),
            'amount_received' => $received === null ? null : Money::format($received),
            'change_amount' => $received === null ? null : Money::format($received - $grandTotal),
        ];
    }

    private function totalTooLarge(): never
    {
        throw ValidationException::withMessages([
            'items' => ['Order amount or tax percentage exceeds the supported range.'],
        ]);
    }
}
