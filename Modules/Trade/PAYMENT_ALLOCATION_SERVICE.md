# PaymentAllocationService Dokumentatsiyasi

## Umumiy ko'rinish
`PaymentAllocationService` - Trade modulining markaziy servisi bo'lib, mijozlarning to'lovlarini **FIFO (First In, First Out)** prinsipi asosida buyurtmalarga taqsimlashni boshqaradi. Servis avtomatik ravishda eng eski qarzlarni birinchi bo'lib to'lashni ta'minlaydi va ko'p valyuta muhitida aniq hisob-kitoblarni saqlaydi.

**Fayl manzili:** `/Modules/Trade/app/Services/PaymentAllocationService.php`

## Asosiy vazifalar

1. **FIFO taqsimlash** - To'lovlarni xronologik tartibda buyurtmalarga taqsimlash
2. **Ko'p valyuta qo'llab-quvvatlash** - Bir xil va turli valyutalar o'rtasida konversiya
3. **Deficit boshqaruvi** - Qaytimlar (order changes) tufayli kelib chiqqan deficitlarni boshqarish
4. **Avtomatik qayta hisoblash** - Order/Payment o'zgarishlarida taqsimlashlarni yangilash
5. **Buyurtma kesh maydonlarini yangilash** - Taqsimlashdan keyin cached fields'larni yangilash

## Arxitektura

```
PaymentAllocationService
│
├── recalculateCustomerAllocations()    [ASOSIY METOD]
│   ├── deleteCustomerAllocations()     (1. Tozalash)
│   ├── getCustomerOrders()             (2. Ma'lumot yuklash)
│   ├── Currency bo'yicha guruhlash     (3. Guruhlash)
│   ├── processPaymentsForCurrency()    (4. Bir valyuta ichida FIFO)
│   ├── processCrossCurrencyPayments()  (5. Turli valyutalar orasida)
│   └── updateCachedFields()            (6. Kesh yangilash)
│
├── Helper metodlar
│   ├── calculateOrderNeed()            - Buyurtmaning qolgan summasi
│   ├── buildEventsForCurrency()        - Voqealar xronologiyasi
│   ├── calculateDeficitsByCurrency()   - Valyuta bo'yicha deficitlar
│   ├── createAllocation()              - Taqsimlash yozuvini yaratish
│   └── getAllocatedAmountFor*()        - Taqsimlangan summalarni olish
```

## Asosiy metodlar

### 1. `recalculateCustomerAllocations(int $customerId)`

Mijoz uchun to'liq taqsimlash jarayonini qayta hisoblaydigan asosiy kirish nuqtasi.

**Jarayon ketma-ketligi:**

```php
DB::transaction(function () {
    // 1. Barcha eski taqsimlashlarni o'chirish
    $this->deleteCustomerAllocations($customerId);

    // 2. Mijoz buyurtmalarini yuklash (items, payments, changes bilan)
    $orders = $this->getCustomerOrders($customerId);

    // 3. Buyurtmalarni valyuta bo'yicha guruhlash
    $ordersByCurrency = $orders->groupBy('currency_id');

    // 4. Har bir order uchun allocated tracker yaratish
    $allocatedByOrder[$orderId] = 0.0;

    // 5. Har bir valyuta uchun FIFO taqsimlash
    foreach ($ordersByCurrency as $currencyId => $currencyOrders) {
        $this->processPaymentsForCurrency(
            $customerId,
            $currencyId,
            $currencyOrders,
            $allocatedByOrder
        );
    }

    // 6. Turli valyutalar orasidagi taqsimlash
    $this->processCrossCurrencyPayments(
        $customerId,
        $orders,
        $allocatedByOrder
    );

    // 7. Barcha buyurtmalar uchun cached fields'larni yangilash
    foreach ($orders as $order) {
        $this->orderService->updateCachedFields($order);
    }
});
```

**Foydalanish:**
```php
// Bitta mijoz uchun
$paymentAllocationService->recalculateCustomerAllocations(123);

// Observer'lardan avtomatik chaqiriladi
```

---

### 2. `processPaymentsForCurrency()`

Bitta valyuta ichida FIFO algoritmi bo'yicha taqsimlashni amalga oshiradi.

**Algoritm qadamlari:**

```php
// 1. Voqealar xronologiyasini yaratish (payments + changes)
$events = $this->buildEventsForCurrency($orders, $currencyId);
// Natija: [
//   ['type' => 'payment', 'date' => '2024-01-01', 'amount' => 1000, ...],
//   ['type' => 'change',  'date' => '2024-01-15', 'amount' => 200, ...],
// ]

// 2. Deficit tracker (qaytimlar uchun)
$deficit = 0.0;

// 3. Voqealarni ketma-ket qayta ishlash
foreach ($events as $event) {

    // CHANGE (Qaytim): Deficit yaratish
    if ($event['type'] === 'change') {
        $deficit += $event['amount'];
        continue;
    }

    // PAYMENT: Avval deficit, keyin orders
    $remainingPayment = $event['amount'];

    // A. Avval deficitni qoplash
    if ($deficit > 0) {
        $offset = min($remainingPayment, $deficit);
        $deficit -= $offset;
        $remainingPayment -= $offset;
    }

    // B. Qolganini buyurtmalarga taqsimlash (FIFO)
    foreach ($orders as $order) {
        $needAmount = $this->calculateOrderNeed($order, $allocatedByOrder[$order->id]);

        if ($needAmount <= 0) continue;

        $applyAmount = min($remainingPayment, $needAmount);

        // Taqsimlash yozuvini yaratish
        $this->createAllocation([
            'payment_id' => $event['payment_id'],
            'order_id' => $order->id,
            'amount' => $applyAmount,
            'amount_in_order_currency' => $applyAmount, // Bir xil valyuta
            'exchange_rate' => 1.0,
            // ...
        ]);

        $allocatedByOrder[$order->id] += $applyAmount;
        $remainingPayment -= $applyAmount;

        if ($remainingPayment <= 0) break;
    }
}
```

**Xususiyatlari:**
- Bir xil valyutada ishlaydi (konversiya kerak emas)
- Deficitlarni birinchi navbatda qoplaydi
- FIFO tartibida buyurtmalarga taqsimlaydi
- `exchange_rate = 1.0` (bir xil valyuta)

---

### 3. `processCrossCurrencyPayments()`

Turli valyutalar o'rtasidagi taqsimlashlarni boshqaradi (masalan, UZS to'lov → USD order).

**Algoritm:**

```php
// 1. Deficitlarni valyuta bo'yicha hisoblash
$deficitByCurrency = $this->calculateDeficitsByCurrency($orders);

// 2. Barcha to'lovlarni xronologik tartibda olish
$payments = OrderPayment::where('customer_id', $customerId)
    ->orderBy('date')->orderBy('id')->get();

// 3. Har bir to'lovni qayta ishlash
foreach ($payments as $payment) {

    // A. Allaqachon taqsimlangan summani hisoblash
    $alreadyAllocated = $this->getAllocatedAmountForPayment($payment->id);
    $remainingPayment = $payment->amount - $alreadyAllocated;

    // B. Avval to'lovning o'z valyutasidagi deficitni qoplash
    if (isset($deficitByCurrency[$payment->currency_id])) {
        $deficitToCover = min($remainingPayment, $deficitByCurrency[$payment->currency_id]);
        $deficitByCurrency[$payment->currency_id] -= $deficitToCover;
        $remainingPayment -= $deficitToCover;
    }

    // C. Turli valyutadagi buyurtmalarga taqsimlash
    foreach ($orders as $order) {

        // Bir xil valyutani o'tkazib yuborish (allaqachon qayta ishlangan)
        if ($payment->currency_id == $order->currency_id) {
            continue;
        }

        $needAmount = $this->calculateOrderNeed($order, $allocatedByOrder[$order->id]);

        // Konversiya: Payment valyuta → Order valyuta
        $convertedAmount = $this->currencyRateService->convert(
            $remainingPayment,
            $payment->currency_id,
            $order->currency_id,
            $payment->date->format('Y-m-d')
        );

        $applyAmount = min($convertedAmount, $needAmount);
        $applyAmountInPaymentCurrency = ($applyAmount / $convertedAmount) * $remainingPayment;

        // Taqsimlash yaratish
        $this->createAllocation([
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'amount' => $applyAmountInPaymentCurrency,        // To'lov valyutasida
            'amount_in_order_currency' => $applyAmount,       // Order valyutasida
            'exchange_rate' => $convertedAmount / $remainingPayment,
            // ...
        ]);

        $allocatedByOrder[$order->id] += $applyAmount;
        $remainingPayment -= $applyAmountInPaymentCurrency;
    }
}
```

**Xususiyatlari:**
- CurrencyRateService orqali konversiya
- Har bir taqsimlash uchun ayirboshlash kursini saqlaydi
- Ikki summa: `amount` (to'lov valyutasi) va `amount_in_order_currency` (order valyutasi)
- Bir xil valyutadagi taqsimlashlarni qayta ishlamaydi

---

### 4. `calculateOrderNeed(Order $order, float $allocated)`

Buyurtmaning qancha qarzlangan (to'lanmagan) summasi qolganini hisoblaydi.

```php
$total = $orderService->calculateTotalAmount($order);  // Items summasi
$discount = $order->discount ?? 0;

$need = $total - $discount - $allocated;

return $need > 0.0000001 ? $need : 0.0;
```

**Formula:**
```
Order Need = Total Amount - Discount - Already Allocated
```

---

### 5. `buildEventsForCurrency(Collection $orders, int $currencyId)`

Berilgan valyuta uchun barcha voqealarni (payments va changes) xronologik tartibda yig'adi.

```php
$events = [
    ['type' => 'payment', 'id' => 1, 'date' => '2024-01-01', 'amount' => 1000, ...],
    ['type' => 'change',  'id' => 2, 'date' => '2024-01-15', 'amount' => 200, ...],
    ['type' => 'payment', 'id' => 3, 'date' => '2024-02-01', 'amount' => 500, ...],
];

// Sorted by: date ASC, id ASC
```

---

### 6. Yordamchi metodlar

```php
// Allocation yaratish
createAllocation(array $data): ?PaymentAllocation

// Allocationlarni o'chirish
deleteCustomerAllocations(int $customerId): void
deletePaymentAllocations(int $paymentId): void

// Taqsimlangan summalarni olish
getAllocatedAmountForOrder(int $orderId): float
getAllocatedAmountForPayment(int $paymentId): float

// Deficitlarni hisoblash
calculateDeficitsByCurrency(Collection $orders): array

// Buyurtmalarni olish
getCustomerOrders(int $customerId): Collection
```

## Ma'lumotlar oqimi - To'liq misol

### Senariy: Ko'p buyurtmali mijoz

**Dastlabki holat:**
```
Mijoz: Alisher (#123)
Valyuta: USD

Buyurtma #1: $1000 (2024-01-01) - To'lanmagan
Buyurtma #2: $2000 (2024-02-01) - To'lanmagan
Buyurtma #3: $500  (2024-03-01) - To'lanmagan
```

---

**Voqea 1: To'lov #1 → $1200 (2024-01-15)**

```
processPaymentsForCurrency() ishlaydi:

1. Events = [
     {type: 'payment', date: '2024-01-15', amount: 1200, payment_id: 1}
   ]

2. Deficit = 0

3. Taqsimlash:
   - Buyurtma #1: min(1200, 1000) = $1000 taqsimlanadi → To'liq to'landi
   - Qoldi: 1200 - 1000 = $200
   - Buyurtma #2: min(200, 2000) = $200 taqsimlanadi
   - Qoldi: $0

Natija:
  Buyurtma #1: $1000 to'langan (100%)
  Buyurtma #2: $200 to'langan ($1800 qarz qoldi)
  Buyurtma #3: $0 to'langan ($500 qarz qoldi)
```

**payment_allocations jadvalidagi yozuvlar:**
| payment_id | order_id | amount | amount_in_order_currency | exchange_rate |
|------------|----------|--------|--------------------------|---------------|
| 1          | 1        | 1000   | 1000                     | 1.0           |
| 1          | 2        | 200    | 200                      | 1.0           |

---

**Voqea 2: Qaytim (Order Change) → $300 (2024-02-10)**

```
Mijoz buyurtmadan $300 qaytarib oldi.

buildEventsForCurrency() yangi event qo'shadi:

Events = [
  {type: 'payment', date: '2024-01-15', amount: 1200},
  {type: 'change',  date: '2024-02-10', amount: 300},   ← Yangi
]

Qaytim deficitga aylanadi:
  deficit = $300
```

**Natija:**
```
Taqsimlashlar o'zgarmaydi (faqat deficit paydo bo'ladi).
Deficit keyingi to'lovlar tomonidan qoplanadi.
```

---

**Voqea 3: To'lov #2 → $1000 (2024-03-01)**

```
processPaymentsForCurrency() ishlaydi:

Events = [
  {type: 'payment', date: '2024-01-15', amount: 1200, payment_id: 1},
  {type: 'change',  date: '2024-02-10', amount: 300},
  {type: 'payment', date: '2024-03-01', amount: 1000, payment_id: 2},  ← Yangi
]

Deficit = $300

To'lov #2 jarayoni:
  1. Deficitni qoplash: min(1000, 300) = $300
     - deficit = 0
     - remainingPayment = 1000 - 300 = $700

  2. Buyurtmalarga taqsimlash:
     - Buyurtma #1: Need = 0 (to'liq to'langan) → o'tkazib yuborish
     - Buyurtma #2: Need = 1800, Allocate = min(700, 1800) = $700
     - Qoldi: $0

Natija:
  Buyurtma #1: $1000 to'langan (100%)
  Buyurtma #2: $900 to'langan ($1100 qarz qoldi)
  Buyurtma #3: $0 to'langan ($500 qarz qoldi)
```

**payment_allocations jadvalidagi qo'shimcha yozuv:**
| payment_id | order_id | amount | amount_in_order_currency |
|------------|----------|--------|--------------------------|
| 2          | 2        | 700    | 700                      |

---

**Voqea 4: Turli valyutali to'lov → 5,000,000 UZS (2024-04-01)**

```
processCrossCurrencyPayments() ishlaydi:

To'lov: 5,000,000 UZS
Buyurtmalar: USD

Konversiya:
  Rate = 12,500 UZS = 1 USD (CurrencyRateService'dan olinadi)
  5,000,000 UZS / 12,500 = $400

Taqsimlash:
  - Buyurtma #2: Need = $1100, Allocate = min(400, 1100) = $400
  - Qoldi: $0

Natija:
  Buyurtma #2: $1300 to'langan ($700 qarz qoldi)
```

**payment_allocations jadvalidagi yozuv:**
| payment_id | order_id | amount      | amount_in_order_currency | currency_id | exchange_rate |
|------------|----------|-------------|--------------------------|-------------|---------------|
| 3          | 2        | 5,000,000   | 400                      | UZS         | 12,500        |

## Ma'lumotlar bazasi tuzilishi

### `payment_allocations` jadvali

```sql
CREATE TABLE payment_allocations (
    id BIGSERIAL PRIMARY KEY,
    payment_id BIGINT,                    -- Manba to'lov (nullable)
    order_id BIGINT NOT NULL,             -- Maqsad buyurtma
    customer_id BIGINT NOT NULL,          -- Mijoz

    amount DECIMAL(20,2) NOT NULL,        -- To'lov valyutasidagi summa
    amount_in_order_currency DECIMAL(20,2), -- Order valyutasidagi summa
    currency_id BIGINT NOT NULL,          -- To'lov valyutasi
    exchange_rate DECIMAL(20,6) DEFAULT 1, -- Konversiya kursi

    allocation_date TIMESTAMP NOT NULL,   -- Taqsimlash sanasi
    allocation_type VARCHAR(50),          -- 'payment', 'adjustment'

    created_by BIGINT,                    -- Yaratgan foydalanuvchi
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

**Asosiy maydonlar:**
- `amount` - To'lov o'z valyutasidagi summa
- `amount_in_order_currency` - Order valyutasiga konversiya qilingan summa
- `exchange_rate` - Ishlatilgan kurs (cross-currency uchun)

## Boshqa servislar bilan integratsiya

### 1. OrderService
```php
// Taqsimlashdan keyin buyurtma keshini yangilash
$orderService->updateCachedFields($order);

// Buyurtma jami summani hisoblash
$total = $orderService->calculateTotalAmount($order);
```

### 2. CurrencyRateService
```php
// Valyuta konversiyasi (cross-currency uchun)
$convertedAmount = $currencyRateService->convert(
    $amount,
    $fromCurrencyId,
    $toCurrencyId,
    $date
);
```

### 3. DebtLedgerService
```php
// Debt ledger'ni qayta hisoblash
$debtLedgerService->rewriteCustomerAllHistory($customerId);
```

## Observer'larda foydalanish

### OrderPaymentObserver

```php
class OrderPaymentObserver
{
    public function created(OrderPayment $payment)
    {
        if ($payment->customer_id) {
            // 1. Taqsimlashlarni qayta hisoblash
            $this->paymentAllocationService->recalculateCustomerAllocations($payment->customer_id);

            // 2. Debt ledger'ni yangilash
            $this->debtLedgerService->rewriteCustomerAllHistory($payment->customer_id);
        }
    }

    public function updated(OrderPayment $payment)
    {
        // Customer o'zgardi
        if ($payment->isDirty('customer_id')) {
            $oldCustomerId = $payment->getOriginal('customer_id');

            // Eski mijoz uchun qayta hisoblash
            if ($oldCustomerId) {
                $this->paymentAllocationService->recalculateCustomerAllocations($oldCustomerId);
            }
        }

        // Yangi mijoz uchun qayta hisoblash
        if ($payment->customer_id) {
            $this->paymentAllocationService->recalculateCustomerAllocations($payment->customer_id);
        }
    }

    public function deleted(OrderPayment $payment)
    {
        if ($payment->customer_id) {
            $this->paymentAllocationService->recalculateCustomerAllocations($payment->customer_id);
        }
    }
}
```

### OrderItemObserver

```php
public function updated(OrderItem $item)
{
    $order = $item->order;

    if ($order && $order->customer_id) {
        // Buyurtma summasi o'zgardi → Taqsimlashni qayta hisoblash
        $this->paymentAllocationService->recalculateCustomerAllocations($order->customer_id);
    }
}
```

### OrderChangeObserver

```php
public function created(OrderChange $change)
{
    $order = $change->order;

    if ($order && $order->customer_id) {
        // Qaytim (change) FIFO'da deficit yaratadi
        $this->paymentAllocationService->recalculateCustomerAllocations($order->customer_id);
    }
}
```

## Afzalliklari

### 1. Avtomatik qarz boshqaruvi
- Qo'lda taqsimlash kerak emas
- Har doim eng eski qarzlar birinchi to'lanadi
- Aniq va izchil taqsimlash

### 2. Ko'p valyuta qo'llab-quvvatlashi
- Bir xil valyuta: To'g'ridan-to'g'ri taqsimlash
- Turli valyutalar: Avtomatik konversiya
- Har bir taqsimlash uchun kurs saqlanadi

### 3. Deficit boshqaruvi
- Qaytimlar (order changes) deficitga aylanadi
- Keyingi to'lovlar avval deficitni qoplaydi
- Aniq balans hisobi

### 4. To'liq audit izi
- Har bir taqsimlash alohida yozuv
- To'lov tarixi to'liq kuzatiladi
- Kim, qachon, qancha taqsimlagan ma'lum

### 5. Yuqori ishlash samaradorligi
- DB tranzaksiyalarida paketli qayta ishlash
- Samarali so'rovlar (eager loading)
- Keshlangan hisoblamalar

### 6. Xatoliklarga chidamlilik
- Validatsiya va guard clauses
- Exception handling
- Nol bo'lishi mumkin bo'lgan qiymatlarni tekshirish

## Eng yaxshi amaliyotlar

### 1. Har doim tranzaksiya ichida ishlash
```php
DB::transaction(function() {
    $service->recalculateCustomerAllocations($customerId);
});
```

### 2. O'zgarishlardan keyin qayta hisoblash
```php
// Order element o'zgardi
OrderItem updated → recalculateCustomerAllocations()

// To'lov qo'shildi/o'zgartirildi
OrderPayment created/updated/deleted → recalculateCustomerAllocations()

// Qaytim berildi
OrderChange created → recalculateCustomerAllocations()

// Mijoz o'zgardi
Customer changed → Eski va yangi mijoz uchun recalculate()
```

### 3. Cached fields'larni yangilash
```php
// Taqsimlashdan keyin
foreach ($customer->orders as $order) {
    $orderService->updateCachedFields($order);
}
```

### 4. Observer'lardan foydalanish
```php
// Observer'larda avtomatik qayta hisoblash
// Qo'lda chaqirish kerak emas
```

## Umumiy senariolar

### 1. Yangi to'lov qo'shildi
```php
// OrderPaymentObserver avtomatik chaqiradi
→ recalculateCustomerAllocations($customerId)
```

### 2. Buyurtma summasi o'zgardi
```php
// OrderItemObserver
→ recalculateCustomerAllocations($customerId)
```

### 3. Qaytim berildi
```php
// OrderChangeObserver
→ recalculateCustomerAllocations($customerId)
// Deficit yaratiladi va keyingi to'lovlar uni qoplaydi
```

### 4. Qo'lda qayta hisoblash
```php
// Konsol buyrug'i
php artisan trade:recalculate-customer-payments 123
```

### 5. Barcha mijozlar uchun qayta hisoblash
```php
php artisan trade:recalculate-customer-payments
```

## Muammolarni bartaraf qilish

### 1. Taqsimlashlar kutilgandek emas
**Tekshirish:**
- Buyurtma sanalari to'g'ri kiritilgan
- To'lov sanalari to'g'ri kiritilgan
- FIFO tartibi xronologik bo'yicha ishlaydi

**Yechim:**
```php
// Barcha taqsimlashlarni qayta hisoblash
$service->recalculateCustomerAllocations($customerId);
```

### 2. Cross-currency taqsimlash xato
**Tekshirish:**
- CurrencyRateService'da kurs mavjudmi
- Kurs to'g'ri sanada mavjudmi
- Konversiya nol bo'lmagan qiymat qaytaradimi

**Yechim:**
```php
// Kursni tekshirish
$rate = $currencyRateService->getRate($fromCurrency, $toCurrency, $date);
```

### 3. Ishlash sekinlashgan
**Optimizatsiya:**
```php
// 1. Katta hajmdagi ma'lumotlar uchun queue'dan foydalanish
dispatch(new RecalculateCustomerPaymentsJob($customerId));

// 2. Paketli qayta ishlash
Customer::chunk(100, function($customers) {
    foreach ($customers as $customer) {
        $service->recalculateCustomerAllocations($customer->id);
    }
});
```

### 4. Orphan allocations (yetim taqsimlashlar)
**Oldini olish:**
```php
// Tozalash
$service->deleteCustomerAllocations($customerId);

// Qayta hisoblash
$service->recalculateCustomerAllocations($customerId);
```

## Kelajakdagi yaxshilanishlar

1. **Prioritet-based taqsimlash**
   - Muayyan buyurtmalarni birinchi to'lash
   - Shoshilinch buyurtmalar uchun

2. **Qisman FIFO override**
   - Maxsus to'lovlar uchun qo'lda taqsimlash
   - Foydalanuvchi nazorati

3. **Real vaqt bildirnomalari**
   - Buyurtma to'liq to'langanda xabar
   - Taqsimlash o'zgarishida ogohlantirish

4. **Performance optimizatsiyasi**
   - Queue-based qayta ishlash
   - Parallel mijozlar uchun
   - Katta hajm uchun

5. **Allocation templates**
   - Mijoz uchun oldindan belgilangan qoidalar
   - Custom taqsimlash strategiyalari

## Xulosa

`PaymentAllocationService` - bu SAM-TRADE tizimining muhim komponenti bo'lib, mijozlar qarzlarini avtomatik va aniq tizimda boshqaradi. FIFO prinsipi, ko'p valyuta qo'llab-quvvatlashi va deficit boshqaruvi bilan u murakkab biznes senarilarini samarali hal qiladi.

**Eslatma:** Har qanday order yoki payment o'zgarishidan keyin observer'lar avtomatik ravishda `recalculateCustomerAllocations()` chaqiradi, shuning uchun qo'lda chaqirish kerak emas.
