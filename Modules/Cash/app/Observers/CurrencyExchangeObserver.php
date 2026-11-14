<?php

namespace Modules\Cash\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Models\CurrencyExchange;

class CurrencyExchangeObserver
{
    public function created(CurrencyExchange $currencyExchange): void
    {
        CalculateCashboxBalanceFromDate::run($currencyExchange->date->format('Y-m-d'));
    }

    public function updated(CurrencyExchange $currencyExchange): void
    {
        $date = min($currencyExchange->date->format('Y-m-d'), substr((string) $currencyExchange->getRawOriginal('date'), 0, 10));
        CalculateCashboxBalanceFromDate::run($date);
    }

    public function deleted(CurrencyExchange $currencyExchange): void
    {
        CalculateCashboxBalanceFromDate::run($currencyExchange->date->format('Y-m-d'));
    }

    public function restored(CurrencyExchange $currencyExchange): void
    {
        CalculateCashboxBalanceFromDate::run($currencyExchange->date->format('Y-m-d'));
    }

    public function forceDeleted(CurrencyExchange $currencyExchange): void
    {
        CalculateCashboxBalanceFromDate::run($currencyExchange->date->format('Y-m-d'));
    }
}
