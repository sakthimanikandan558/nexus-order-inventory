<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * All money calculations use integer paise/cents, not floating point.
 * The Phase 2 totals use DECIMAL(14,2).
 */
final class Money
{
    public const MAX_MINOR = 99_999_999_999_999;

    public static function toMinor(string|int|float $amount): int
    {
        $value = (string) $amount;

        if (! preg_match('/^([0-9]{1,12})(?:\.([0-9]{1,2}))?$/D', $value, $parts)) {
            throw new InvalidArgumentException('Invalid non-negative decimal amount.');
        }

        return ((int) $parts[1] * 100) + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    public static function format(int $minor): string
    {
        if ($minor < 0 || $minor > self::MAX_MINOR) {
            throw new InvalidArgumentException('Amount exceeds supported range.');
        }

        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Percentages are stored in hundredths of one percent.
     * Example 8.25% = 825 basis points. Round half up once per merged product line.
     * Split the multiplication to avoid overflowing a 64-bit integer.
     */
    public static function tax(int $subtotalMinor, int $basisPoints): int
    {
        return intdiv($subtotalMinor, 10_000) * $basisPoints
            + intdiv(($subtotalMinor % 10_000) * $basisPoints + 5_000, 10_000);
    }
}
