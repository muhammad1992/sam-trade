<?php

namespace Modules\Cash\Services;

use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;

class CurrencyRateService
{
    public function convert(float $amount, int $fromCurrencyId, int $toCurrencyId, string $date): float
    {
        if ($fromCurrencyId === $toCurrencyId) {
            return (float)$amount;
        }

        $date = substr($date, 0, 10);

        $rate = (float)(CurrencyRate::getRate($date, Currency::USD_ID) ?? 0);

        if ($rate <= 0) {
            return 0.0;
        }

        if ($fromCurrencyId === Currency::UZS_ID && $toCurrencyId === Currency::USD_ID) {
            return (float)($amount / $rate);
        }

        if ($fromCurrencyId === Currency::USD_ID && $toCurrencyId === Currency::UZS_ID) {
            return (float)($amount * $rate);
        }

        return (float)$amount;
    }
}
