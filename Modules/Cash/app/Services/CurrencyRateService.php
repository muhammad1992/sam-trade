<?php

namespace Modules\Cash\Services;

use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;

class CurrencyRateService
{
    /**
     * $rate berilsa (to'lovning o'zida saqlangan kurs) shu ishlatiladi, aks holda sanadagi jadval kursi olinadi.
     */
    public function convert(float $amount, int $fromCurrencyId, int $toCurrencyId, string $date, ?float $rate = null): float
    {
        if ($fromCurrencyId === $toCurrencyId) {
            return (float) $amount;
        }

        $rate = $rate > 0 ? $rate : (float) ($this->usdRate($date) ?? 0);

        if ($rate <= 0) {
            return 0.0;
        }

        if ($fromCurrencyId === Currency::UZS_ID && $toCurrencyId === Currency::USD_ID) {
            return (float) ($amount / $rate);
        }

        if ($fromCurrencyId === Currency::USD_ID && $toCurrencyId === Currency::UZS_ID) {
            return (float) ($amount * $rate);
        }

        return (float) $amount;
    }

    /**
     * Sanadagi dollar kursi (1 USD = N UZS); shu sanagacha kurs kiritilmagan bo'lsa null
     */
    public function usdRate(string $date): ?float
    {
        $rate = CurrencyRate::getRate(substr($date, 0, 10), Currency::USD_ID);

        return $rate === null ? null : (float) $rate;
    }
}
