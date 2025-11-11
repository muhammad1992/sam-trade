# Customer Accounting System Test Cases

## Debt Ledger & Payment Allocation Scenarios

### 1. Opening Balance Cases

#### Case 1.1: Zakaz kiritildi, oldingi opening balance bor edi, debt holatida
- Opening balance: 1,000,000 UZS (debit - qarz)
- Yangi order: 500,000 UZS
- Debt ledger entries:
  ```
  2024-01-01 | debit  | 1,000,000 | Balance: 1,000,000 | Opening balance
  2024-01-15 | debit  |   500,000 | Balance: 1,500,000 | Order #1
  ```
- Natija: Total debt = 1,500,000 UZS

#### Case 1.2: Zakaz kiritildi, oldingi opening balance bor edi, predoplata holatida
- Opening balance: -500,000 UZS (credit - predoplata)
- Yangi order: 300,000 UZS
- Debt ledger entries:
  ```
  2024-01-01 | credit |   500,000 | Balance: -500,000 | Opening balance
  2024-01-15 | debit  |   300,000 | Balance: -200,000 | Order #1
  ```
- Payment allocation: Automatic (300,000 allocated to Order #1)
- Natija:
  - Order #1: to'liq to'langan
  - Remaining credit = 200,000 UZS

#### Case 1.3: Zakaz kiritildi, opening balance order'dan katta (predoplata)
- Opening balance: -2,000,000 UZS (credit - predoplata)
- Yangi order #1: 500,000 UZS
- Yangi order #2: 800,000 UZS
- Debt ledger entries:
  ```
  2024-01-01 | credit | 2,000,000 | Balance: -2,000,000 | Opening balance
  2024-01-15 | debit  |   500,000 | Balance: -1,500,000 | Order #1
  2024-01-20 | debit  |   800,000 | Balance:   -700,000 | Order #2
  ```
- Natija:
  - Order #1: to'liq to'langan
  - Order #2: to'liq to'langan
  - Remaining credit = 700,000 UZS

### 2. Payment Allocation Cases (FIFO)

#### Case 2.1: Payment kiritildi, bir nechta order'lar mavjud
- Order #1: 1,000,000 UZS (2024-01-01)
- Order #2: 2,000,000 UZS (2024-01-15)
- Order #3: 1,500,000 UZS (2024-02-01)
- Payment: 2,500,000 UZS (2024-02-10)
- Natija:
  - Order #1: to'liq to'langan (1,000,000)
  - Order #2: qisman to'langan (1,500,000)
  - Order #3: to'lanmagan
  - Remaining debt: 2,000,000 UZS

#### Case 2.2: Payment order'dan katta (predoplata)
- Order #1: 500,000 UZS
- Payment: 1,000,000 UZS
- Natija:
  - Order #1: to'liq to'langan
  - Predoplata: 500,000 UZS

### 3. Currency Conversion Cases

#### Case 3.1: Payment currency != Order currency (bog'langan order)
- Order #1: 100 USD
- Currency rate: 1 USD = 12,600 UZS
- Payment: 1,260,000 UZS (order'ga bog'langan)
- Natija:
  - Payment converted to USD: 100 USD
  - Order to'liq to'langan
  - Debt ledger'da: "Payment #X (Converted from UZS to USD)"

#### Case 3.2: Payment currency != Order currency (FIFO)
- Order #1: 100 USD
- Order #2: 200 USD
- Payment: 150 USD (bog'lanmagan)
- Natija:
  - Order #1: to'liq to'langan (100 USD)
  - Order #2: qisman to'langan (50 USD)

#### Case 3.3: Aralash currency'lar
- Order #1: 1,000,000 UZS
- Order #2: 100 USD
- Payment #1: 500,000 UZS
- Payment #2: 100 USD
- Natija:
  - UZS payment faqat UZS order'ga
  - USD payment faqat USD order'ga

### 4. Order Change (Qaytim) Cases

#### Case 4.1: Oddiy qaytim
- Order #1: 1,000,000 UZS (to'liq to'langan)
- Order change: 200,000 UZS qaytim
- Natija:
  - Order paid_amount: 800,000 UZS
  - Customer'ga 200,000 UZS qaytim

#### Case 4.2: Qisman to'langan order'dan qaytim
- Order #1: 1,000,000 UZS
- Payment: 600,000 UZS
- Order change: 200,000 UZS qaytim
- Natija:
  - Order paid_amount: 400,000 UZS
  - Remaining debt: 600,000 UZS

### 5. Complex Scenarios

#### Case 5.1: Opening balance + Orders + Payments + Changes
- Opening balance: 500,000 UZS (debt)
- Order #1: 1,000,000 UZS (2024-01-01)
- Payment #1: 800,000 UZS (2024-01-05)
- Order #2: 2,000,000 UZS (2024-01-10)
- Payment #2: 1,500,000 UZS (2024-01-15)
- Order change #1: 300,000 UZS qaytim (2024-01-20)
- Natija:
  - Total debit: 3,500,000 + 300,000 = 3,800,000
  - Total credit: 2,300,000
  - Final balance: 1,500,000 UZS debt

#### Case 5.2: Multi-currency with conversion
- Order #1: 100 USD (2024-01-01)
- Order #2: 1,260,000 UZS (2024-01-05)
- Payment #1: 50 USD (2024-01-10)
- Payment #2: 2,000,000 UZS (2024-01-15, order #1 ga bog'langan)
- Natija:
  - Payment #2 converted: ~158 USD (rate dependent)
  - Order #1: overpaid (58 USD predoplata)
  - Order #2: to'liq to'langan

### 6. Date-based Recalculation Cases

#### Case 6.1: Recalculate from specific date
- Transactions before 2024-01-15: saqlangan
- Transactions from 2024-01-15: qayta hisoblanadi
- Opening balance: hisobga olinadi

#### Case 6.2: Full recalculation (null date)
- Barcha debt ledger entries o'chiriladi (opening balance'dan tashqari)
- Barcha payment allocations o'chiriladi
- Boshidan qayta hisoblanadi

### 7. Edge Cases

#### Case 7.1: Zero amount order
- Order with 0 amount: debt ledger'ga yozilmaydi

#### Case 7.2: Deleted order with payments
- Order soft deleted
- Payments remain allocated
- Recalculation skips deleted orders

#### Case 7.3: Payment without customer
- Payment has order_id, order has customer_id
- System uses order's customer_id

#### Case 7.4: Concurrent payments
- Multiple payments same date/time
- Processed by ID order (ascending)

### 8. Balance Calculation Cases

#### Case 8.1: Running balance per currency
- UZS transactions: separate running balance
- USD transactions: separate running balance
- No cross-currency balance mixing

#### Case 8.2: Balance after each operation
```
Opening: +1,000,000 → Balance: 1,000,000
Order:   +2,000,000 → Balance: 3,000,000
Payment: -1,500,000 → Balance: 1,500,000
Change:  +500,000   → Balance: 2,000,000
```

### 9. Observer Trigger Cases

#### Case 9.1: Order CRUD
- Created: Debt ledger debit entry
- Updated: Recalculate from order date
- Deleted: Recalculate from order date

#### Case 9.2: Payment CRUD
- Created: Debt ledger credit + allocation
- Updated: Recalculate from min(old_date, new_date)
- Deleted: Recalculate from payment date

#### Case 9.3: OrderItem CRUD
- Any change: Recalculate order total, then customer accounting

#### Case 9.4: OrderChange CRUD
- Created: Debt ledger debit + negative allocation
- Updated: Recalculate from min(old_date, new_date)
- Deleted: Recalculate from change date

### 10. Service Method Cases

#### Case 10.1: CustomerAccountingService::recalculateCustomerAccountingFromDate()
- Input: customer_id, from_date (nullable)
- Process:
  1. Clear old data from date
  2. Get opening balances
  3. Get orders from date
  4. Get payments from date
  5. Get changes from date
  6. Process chronologically
  7. Recalculate running balances

#### Case 10.2: DebtLedgerService::recalculateRunningBalances()
- Groups by currency
- Orders by date, then ID
- Calculates cumulative balance

#### Case 10.3: PaymentAllocationService::allocatePaymentFIFO()
- Gets unpaid orders (same currency)
- Orders by date (oldest first)
- Allocates until payment exhausted

## Implementation Logic for Each Case

### Case 1.1 Implementation: Debt + New Order
```php
// Opening balance (debt)
$debtLedgerService->createOpeningBalance(
    customerId: 1,
    amount: 1000000,  // positive = debt
    currencyId: 1,
    date: '2024-01-01',
    description: 'Opening balance'
);

// New order created
$order = Order::create([...]);
// Observer triggers → CustomerAccountingService→handleOrderCreated()
// → DebtLedgerService→handleOrderCreated()
// Creates: debit entry, balance recalculated to 1,500,000
```

### Case 1.2 Implementation: Predoplata + New Order
```php
// Opening balance (predoplata)
$debtLedgerService->createOpeningBalance(
    customerId: 1,
    amount: -500000,  // negative = credit/predoplata
    currencyId: 1,
    date: '2024-01-01',
    description: 'Opening balance (prepayment)'
);

// New order created (300,000)
// System should:
1. Create debit entry for order
2. Automatically allocate existing credit to this order
3. Update order paid_amount = 300,000
4. Remaining credit = 200,000
```

### Case 2.1 Implementation: FIFO Payment Allocation
```php
// In PaymentAllocationService::allocatePaymentFIFO()
$unpaidOrders = DB::table('orders')
    ->where('customer_id', $customerId)
    ->where('currency_id', $paymentCurrencyId)
    ->whereRaw('total_amount > paid_amount')
    ->orderBy('date')  // FIFO: oldest first
    ->orderBy('id')
    ->get();

foreach ($unpaidOrders as $order) {
    $orderDebt = $order->total_amount - $order->paid_amount;
    $amountToAllocate = min($remainingAmount, $orderDebt);
    // Allocate and continue...
}
```

### Case 3.1 Implementation: Currency Conversion
```php
// In DebtLedgerService::handlePaymentCreated()
if ($payment->order_id) {
    $order = DB::table('orders')->where('id', $payment->order_id)->first();

    if ($order && $order->currency_id != $payment->currency_id) {
        // Convert payment to order currency
        $convertedAmount = $this->currencyRateService->convert(
            $amount,
            $payment->currency_id,  // from
            $order->currency_id,     // to
            $payment->date          // rate date
        );

        // Create ledger entry in order currency
        $currencyId = $order->currency_id;
        $amount = $convertedAmount;
        $description .= " (Converted from {$payment->currency_id} to {$order->currency_id})";
    }
}
```

### Case 4.1 Implementation: Order Change (Qaytim)
```php
// In PaymentAllocationService::allocateOrderChange()
$this->createAllocation(
    customerId: $customerId,
    paymentId: null,  // no payment for refund
    orderId: $change->order_id,
    amount: -$changeAmount,  // negative for refund
    currencyId: $currencyId,
    date: $change->date,
    type: 'change',
    changeId: $change->id
);

// Update order paid_amount
$this->updateOrderPaidAmount($change->order_id);
// paid_amount = sum(payment allocations) - sum(change allocations)
```

### Case 5.1 Implementation: Complex Scenario Processing
```php
// In CustomerAccountingService::processAccountingOperations()
$allOperations = collect()
    ->merge($openingBalances)
    ->merge($orders)
    ->merge($payments)
    ->merge($changes)
    ->sortBy([
        ['date', 'asc'],
        ['id', 'asc']  // For same date, process by ID
    ]);

foreach ($allOperations as $operation) {
    switch ($operation->operation_type) {
        case 'opening_balance':
            // Already in ledger, skip
            break;
        case 'order':
            $this->debtLedgerService->handleOrderCreated($operation);
            break;
        case 'payment':
            $this->debtLedgerService->handlePaymentCreated($operation);
            $this->paymentAllocationService->allocatePayment($operation);
            break;
        case 'change':
            $this->debtLedgerService->handleOrderChangeCreated($operation);
            $this->paymentAllocationService->allocateOrderChange($operation);
            break;
    }
}

// Finally recalculate running balances
$this->debtLedgerService->recalculateRunningBalances($customerId);
```

## Test Implementation Notes

### Required Test Data:
1. Multiple customers
2. Multiple currencies with rates
3. Orders with various dates and amounts
4. Payments (linked and unlinked)
5. Order changes (refunds)
6. Opening balances

### Validation Points:
1. Debt ledger balance accuracy
2. Payment allocation correctness
3. Order paid_amount/remaining_amount
4. Currency conversion accuracy
5. FIFO order compliance
6. Transaction atomicity
7. Date-based filtering

### Performance Considerations:
1. Batch processing for large datasets
2. Index usage optimization
3. Transaction scope management
4. Memory usage in collections