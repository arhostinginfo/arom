<?php

namespace App\Support;

use App\Services\AppSettings;

/**
 * PDF config of Admin > Page setup (03/12/2026), applied when an invoice PDF is made; the saved amounts never change.
 * - Decimals (2 or 3) of the item table's Rate, IGST and Total columns.
 * - Grand total rounding, as Tally does it: to the nearest rupee (₹1) Normal, Upward or Downward, the difference printed
 *   as a "Round off" line; "No rounding" prints the grand total as saved.
 */
class PdfFormat
{
    public const DECIMALS = 'pdf_decimals';

    public const ROUNDING = 'pdf_grand_total_rounding';

    public const DECIMAL_CHOICES = [2 => '2 decimals (e.g. 1,250.50)', 3 => '3 decimals (e.g. 1,250.500)'];

    public const ROUNDING_CHOICES = [
        'none' => 'No rounding (as saved)',
        'normal' => 'Normal: to the nearest ₹1 (.50 and above goes up)',
        'up' => 'Upward: always up to the next ₹1',
        'down' => 'Downward: always down to the ₹1 below',
    ];

    public static function decimals(): int
    {
        $d = (int) rescue(fn () => app(AppSettings::class)->get(self::DECIMALS), 2, false);

        return array_key_exists($d, self::DECIMAL_CHOICES) ? $d : 2;
    }

    public static function rounding(): string
    {
        $r = (string) rescue(fn () => app(AppSettings::class)->get(self::ROUNDING), 'none', false);

        return array_key_exists($r, self::ROUNDING_CHOICES) ? $r : 'none';
    }

    /** The grand total as printed, rounded to the rupee by $mode (none / normal / up / down). */
    public static function grandTotal(float $amount, ?string $mode = null): float
    {
        // round() first, so a float like 1234.0000000001 does not go up a whole rupee
        $a = round($amount, 2);

        return match ($mode ?? self::rounding()) {
            'normal' => round($a, 0, PHP_ROUND_HALF_UP),
            'up' => ceil($a),
            'down' => floor($a),
            default => $a,
        };
    }
}
