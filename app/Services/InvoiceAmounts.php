<?php

namespace App\Services;

class InvoiceAmounts
{
    public static function stateCode(?string $name): ?string
    {
        $state = strtolower(trim(str_replace('&', 'and', $name ?? '')));
        return config('oel.states')[$state] ?? null;
    }

    public static function split(float $amount, ?string $state): array
    {
        $gross = (int) round($amount * 100);
        $rate = config('oel.gst_rate');
        $base = config('oel.gst_inclusive') ? (int) round($gross * 100 / (100 + $rate)) : $gross;
        $tax = config('oel.gst_inclusive') ? $gross - $base : (int) round($base * $rate / 100);
        $intra = $state !== null && $state === config('oel.company.state_code');
        $half = intdiv($tax, 2);
        $parts = $intra ? ['CGST' => $half / 100, 'SGST' => ($tax - $half) / 100] : ['IGST' => $tax / 100];

        return ['base' => $base / 100, 'gst' => $tax / 100, 'total' => ($base + $tax) / 100,
            'parts' => $parts, 'rate' => $intra ? $rate / 2 : $rate];
    }

    public static function words(float $amount): string
    {
        $paise = (int) round($amount * 100);
        $whole = self::spell(intdiv($paise, 100));
        $fraction = $paise % 100;
        return $whole.' Rupees'.($fraction ? ' and '.self::spell($fraction).' Paise' : '').' Only';
    }

    private static function spell(int $n): string
    {
        foreach ([10000000=>'Crore', 100000=>'Lakh', 1000=>'Thousand', 100=>'Hundred'] as $unit=>$label) {
            if ($n >= $unit) {
                return self::spell(intdiv($n, $unit)).' '.$label.($n % $unit ? ' '.self::spell($n % $unit) : '');
            }
        }
        $small = explode(' ', 'Zero One Two Three Four Five Six Seven Eight Nine Ten Eleven Twelve Thirteen Fourteen Fifteen Sixteen Seventeen Eighteen Nineteen');
        if ($n < 20) {
            return $small[$n];
        }
        $tens = [2=>'Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
        return $tens[intdiv($n, 10)].($n % 10 ? ' '.$small[$n % 10] : '');
    }
}
