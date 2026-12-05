<?php

declare(strict_types=1);

namespace App\Support\Helpers;

/**
 * Taka amounts in English words with the South Asian grouping (thousand, lakh, crore),
 * as printed on Bangladeshi money receipts: "Taka One Thousand Six Hundred Only".
 */
final class AmountInWords
{
    private const ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];

    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function taka(int $poisha): string
    {
        $taka = intdiv(abs($poisha), 100);
        $paisa = abs($poisha) % 100;

        $words = 'Taka '.($taka === 0 ? 'Zero' : self::number($taka));

        if ($paisa > 0) {
            $words .= ' and Poisha '.self::belowHundred($paisa);
        }

        return $words.' Only';
    }

    private static function number(int $value): string
    {
        $parts = [];

        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand'], [100, 'Hundred']] as [$size, $name]) {
            if ($value >= $size) {
                $count = intdiv($value, $size);
                $parts[] = ($size === 10000000 ? self::number($count) : self::belowHundred($count)).' '.$name;
                $value %= $size;
            }
        }

        if ($value > 0) {
            $parts[] = self::belowHundred($value);
        }

        return implode(' ', $parts);
    }

    private static function belowHundred(int $value): string
    {
        if ($value < 20) {
            return self::ONES[$value];
        }

        return trim(self::TENS[intdiv($value, 10)].' '.self::ONES[$value % 10]);
    }
}
