<?php

namespace Modules\Trade\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Cash\Models\Currency;
use Modules\Cash\Services\CurrencyRateService;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderPayment;

class DebtLedgerService
{
    public function __construct(
        protected CurrencyRateService $currencyRateService,
        protected PaymentService $paymentService
    ) {
    }

    /**
     * Opening balance yaratish
     * debt_ledgers.is_opening_balance=true bo'lgan yozuvlar yaratish
     * Bu mijozning boshlang'ich qarzi yoki predoplatasi uchun
     */
    public function createOpeningBalance(
        int     $customerId,
        float   $amount,
        int     $currencyId,
        string  $date,
        ?string $description = null
    ): DebtLedger
    {
        return DebtLedger::create([
            'customer_id' => $customerId,
            'date' => $date,
            'type' => $amount > 0 ? 'debit' : 'credit',
            'amount' => abs($amount),
            'balance' => $amount,
            'currency_id' => $currencyId,
            'description' => $description ?? 'Opening balance',
            'is_opening_balance' => true,
            'reference_type' => 'opening',
            'order_id' => null,
            'payment_id' => null
        ]);
    }

    public function getOpeningAmount(int $customerId, int $currencyId): float
    {
        return DebtLedger::where('customer_id', $customerId)
            ->where('currency_id', $currencyId)
            ->where('is_opening_balance', true)
            ->value('balance') ?? 0.0;
    }

    public function getOpeningDate(int $customerId): ?string
    {
        return DebtLedger::where('customer_id', $customerId)
            ->where('is_opening_balance', true)
            ->orderBy('date')
            ->value('date');
    }
}
