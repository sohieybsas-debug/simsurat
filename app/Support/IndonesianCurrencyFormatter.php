<?php

namespace App\Support;

class IndonesianCurrencyFormatter
{
    public static function terbilangFromDecimal(float|int|string $amount): string
    {
        $normalized = number_format((float) $amount, 2, '.', '');
        [$rupiahPart, $decimalPart] = explode('.', $normalized);

        $rupiah = (int) $rupiahPart;
        $result = trim(self::ucwordsTerbilang(self::spell($rupiah))) . ' rupiah';

        $sen = (int) $decimalPart;
        if ($sen > 0) {
            $result .= ' ' . trim(self::spell($sen)) . ' sen';
        }

        return trim(preg_replace('/\s+/', ' ', $result) ?? $result);
    }

    private static function spell(int $value): string
    {
        $value = abs($value);
        $words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        return match (true) {
            $value < 12 => ' ' . $words[$value],
            $value < 20 => self::spell($value - 10) . ' belas',
            $value < 100 => self::spell(intdiv($value, 10)) . ' puluh' . self::spell($value % 10),
            $value < 200 => ' seratus' . self::spell($value - 100),
            $value < 1000 => self::spell(intdiv($value, 100)) . ' ratus' . self::spell($value % 100),
            $value < 2000 => ' seribu' . self::spell($value - 1000),
            $value < 1000000 => self::spell(intdiv($value, 1000)) . ' ribu' . self::spell($value % 1000),
            $value < 1000000000 => self::spell(intdiv($value, 1000000)) . ' juta' . self::spell($value % 1000000),
            $value < 1000000000000 => self::spell(intdiv($value, 1000000000)) . ' miliar' . self::spell($value % 1000000000),
            default => self::spell(intdiv($value, 1000000000000)) . ' triliun' . self::spell($value % 1000000000000),
        };
    }

    private static function ucwordsTerbilang(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return 'Nol';
        }

        return ucfirst($value);
    }
}
