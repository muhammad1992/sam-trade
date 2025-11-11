<?php

namespace Modules\Trade\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Cash\Services\CurrencyRateService;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Models\PaymentAllocation;

class PaymentAllocationService
{
    public function __construct(
        protected CurrencyRateService $currencyRateService,
        protected OrderService $orderService,
        protected PaymentService $paymentService
    ) {
    }

    //todo
}
