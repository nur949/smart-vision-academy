<?php

namespace App\Support;

/**
 * Amount in words for Bangladeshi invoices, using the lakh / crore system.
 * 12450.50 => "Twelve thousand four hundred fifty taka and fifty paisa only"
 */
class TakaWords
{
    protected const ONES = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten',
        'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];

    protected const TENS = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

    public static function convert(float|int|string $amount): string
    {
        $amount = round((float) $amount, 2);
        $taka = (int) floor($amount);
        $paisa = (int) round(($amount - $taka) * 100);
        $words = $taka === 0 ? 'zero' : self::below10Crore($taka);
        $text = $words.' taka';
        if ($paisa > 0) {
            $text .= ' and '.self::twoDigits($paisa).' paisa';
        }
        return ucfirst(trim(preg_replace('/\s+/', ' ', $text))).' only';
    }

    protected static function below10Crore(int $n): string
    {
        $parts = [];
        if ($n >= 10000000) {
            $parts[] = self::below10Crore(intdiv($n, 10000000)).' crore';
            $n %= 10000000;
        }
        foreach ([[100000, 'lakh'], [1000, 'thousand'], [100, 'hundred']] as [$size, $name]) {
            if ($n >= $size) {
                $parts[] = self::twoDigits(intdiv($n, $size)).' '.$name;
                $n %= $size;
            }
        }
        if ($n > 0) {
            $parts[] = self::twoDigits($n);
        }
        return implode(' ', $parts);
    }

    protected static function twoDigits(int $n): string
    {
        if ($n < 20) {
            return self::ONES[$n];
        }
        return trim(self::TENS[intdiv($n, 10)].' '.self::ONES[$n % 10]);
    }
}
