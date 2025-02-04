<?php

namespace Modules\Cash\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceForCashbox;
use Modules\Cash\Models\CurrencyExchange;

class CurrencyExchangeObserver
{
    public function created(CurrencyExchange $currencyExchange): void
    {
        CalculateCashboxBalanceForCashbox::run($currencyExchange->date, $currencyExchange->cashbox_id);
    }

    public function updated(CurrencyExchange $currencyExchange): void
    {
        CalculateCashboxBalanceForCashbox::run($currencyExchange->date, $currencyExchange->cashbox_id);
    }

    public function deleted(CurrencyExchange $currencyExchange): void
    {
        CalculateCashboxBalanceForCashbox::run($currencyExchange->date, $currencyExchange->cashbox_id);
    }

    public function restored(CurrencyExchange $currencyExchange): void
    {
        CalculateCashboxBalanceForCashbox::run($currencyExchange->date, $currencyExchange->cashbox_id);
    }

    public function forceDeleted(CurrencyExchange $currencyExchange): void
    {
        CalculateCashboxBalanceForCashbox::run($currencyExchange->date, $currencyExchange->cashbox_id);
    }
}
