<?php

namespace App;

class Currency
{
    private const RATES = [
        'TZS' => 1.0,
        'KES' => 0.051,
        'UGX' => 1.44,
        'USD' => 0.00039,
    ];

    public static function supported(): array
    {
        return array_keys(self::RATES);
    }

    public static function current(): string
    {
        $c = strtoupper(trim((string)($_COOKIE['md_currency'] ?? 'TZS')));
        return isset(self::RATES[$c]) ? $c : 'TZS';
    }

    public static function format(float $tzsAmount, ?string $currency = null): string
    {
        $cur = $currency ? strtoupper($currency) : self::current();
        if (!isset(self::RATES[$cur])) {
            $cur = 'TZS';
        }
        $val = $tzsAmount * self::RATES[$cur];
        if ($cur === 'USD') {
            return '$ ' . number_format($val, 2);
        }
        return $cur . ' ' . number_format(round($val, 0), 0);
    }
}
