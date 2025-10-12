# RecalculateCustomerPayments Action Dokumentatsiyasi

## Umumiy ko'rinish
`RecalculateCustomerPayments` - Trade modulidagi yuqori darajali action klass bo'lib, mijozning barcha to'lov ma'lumotlarini **to'liq qayta hisoblash** uchun markazlashtirilgan kirish nuqtasi. U PaymentAllocationService va DebtLedgerService'ni koordinatsiya qiladi, mijoz qarzlari va to'lovlari bo'yicha barcha hisob-kitoblarning aniq va izchil holatda bo'lishini ta'minlaydi.

**Fayl manzili:** `/Modules/Trade/app/Actions/RecalculateCustomerPayments.php`

## Action nima?

Laravel Actions (lorisleiva/laravel-actions) kutubxonasidan foydalangan holda yaratilgan action klass quyidagi ko'p shaklda ishlashi mumkin:

- **Artisan Command** - `php artisan trade:recalculate-customer-payments`
- **Service Method** - `RecalculateCustomerPayments::run($customerId)`
- **Job** - `dispatch(new RecalculateCustomerPayments($customerId))`
- **Controller** - HTTP so'rovlarni boshqarish uchun

## Asosiy vazifa

Mijoz uchun quyidagi ikki muhim jarayonni ketma-ket qayta hisoblash:

1. **Payment Allocations (FIFO)** - To'lovlarni buyurtmalarga taqsimlash va order cached fields'larni yangilash
2. **Debt Ledger Balances** - Qarz tarixi va balanslarni qayta hisoblash

## Arxitektura

```
RecalculateCustomerPayments
│
├── Dependencies (Constructor Injection)
│   ├── DebtLedgerService           - Qarz tarixi va balanslarni boshqarish
│   └── PaymentAllocationService    - FIFO taqsimlashni boshqarish
│
├── handle(int $customerId)         - Asosiy biznes logika
│   ├── Step 1: recalculateCustomerAllocations()
│   │   ├── Delete old allocations
│   │   ├── Process same-currency payments (FIFO)
│   │   ├── Process cross-currency payments
│   │   └── Update order cached fields
│   │
│   └── Step 2: rewriteCustomerAllHistory()
│       ├── Delete calculated history
│       ├── Get opening balance
│       ├── Build events timeline
│       └── Recreate debt ledger with running balances
│
└── asCommand($command)             - Console command handler
    ├── Single customer mode
    └── All customers mode
```

## Kod tuzilmasi

```php
<?php

namespace Modules\Trade\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Models\Customer;
use Modules\Trade\Services\DebtLedgerService;
use Modules\Trade\Services\PaymentAllocationService;

class RecalculateCustomerPayments
{
    use AsAction;

    public function __construct(
        protected DebtLedgerService        $debtLedgerService,
        protected PaymentAllocationService $paymentAllocationService,
    ) {}

    /**
     * Mijoz uchun barcha to'lov ma'lumotlarini qayta hisoblash
     * - To'lov taqsimotlari (FIFO) va order cached fields
     * - Qarz tarixi balanslari
     */
    public function handle(int $customerId): void
    {
        // 1. Mijoz to'lov taqsimotlarini (FIFO) qayta hisoblash
        //    va order cached fields'larni yangilash
        $this->paymentAllocationService->recalculateCustomerAllocations($customerId);

        // 2. Qarz tarixi balanslarini qayta hisoblash
        $this->debtLedgerService->rewriteCustomerAllHistory($customerId);
    }

    // Konsol buyrug'i konfiguratsiyasi
    public string $commandSignature = 'trade:recalculate-customer-payments {customerId? : The customer ID}';
    public string $commandDescription = 'Recalculate all payment data (debt ledgers, order cache, allocations) for a customer or all customers';

    public function asCommand($command): void
    {
        $customerId = (int)$command->argument('customerId');

        if ($customerId) {
            $command->info("Recalculating payment data for customer #{$customerId}...");
            $this->handle($customerId);
        } else {
            $command->info('Recalculating payment data for all customers...');
            foreach (Customer::pluck('id') as $customerId) {
                $command->info("Recalculating payment data for customer #{$customerId}...");
                $this->handle($customerId);
            }
        }

        $command->info('✓ Payment data recalculated successfully');
    }
}
```

## Asosiy metodlar

### 1. `handle(int $customerId)`

Mijoz uchun to'lov ma'lumotlarini to'liq qayta hisoblaydigan asosiy metod.

**Parametrlar:**
- `$customerId` (int) - Mijoz ID'si

**Qaytarish:**
- void

**Jarayon:**

```php
public function handle(int $customerId): void
{
    // Qadam 1: Payment Allocations (FIFO)
    $this->paymentAllocationService->recalculateCustomerAllocations($customerId);

    // Bu quyidagilarni bajaradi:
    // - Eski allocationlarni o'chiradi
    // - Bir xil valyutada FIFO taqsimlash
    // - Turli valyutalar orasida taqsimlash
    // - Order cached fields yangilash (paid_amount, remaining_amount, etc.)

    // Qadam 2: Debt Ledger History
    $this->debtLedgerService->rewriteCustomerAllHistory($customerId);

    // Bu quyidagilarni bajaradi:
    // - Barcha valyutalar uchun debt ledger'ni qayta yozadi
    // - Har bir currency uchun opening balance'dan boshlaydi
    // - Orders, payments, changes xronologik tartibda qayta ishlaydi
    // - Running balance'ni to'g'ri hisoblaydi
}
```

**Foydalanish:**

```php
// Service sifatida
RecalculateCustomerPayments::run(123);

// Yoki dependency injection orqali
app(RecalculateCustomerPayments::class)->handle(123);

// Yoki dispatch orqali (queue)
dispatch(new RecalculateCustomerPayments(123));
```

---

### 2. `asCommand($command)`

Artisan console command handler. Bitta mijoz yoki barcha mijozlar uchun qayta hisoblash imkonini beradi.

**Foydalanish:**

```bash
# Bitta mijoz uchun
php artisan trade:recalculate-customer-payments 123

# Barcha mijozlar uchun
php artisan trade:recalculate-customer-payments
```

**Natija:**
```
Recalculating payment data for customer #123...
✓ Payment data recalculated successfully
```

## Nima qayta hisoblanadi?

### 1. Payment Allocations (PaymentAllocationService)

**Taqsimlashlar:**
- `payment_allocations` jadvalidagi barcha yozuvlar o'chiriladi
- FIFO prinsipi bo'yicha qaytadan taqsimlash:
  - Bir xil valyutadagi to'lovlar birinchi (exchange_rate = 1.0)
  - Turli valyutalar orasidagi to'lovlar keyingi (konversiya bilan)
- Deficit (order changes/qaytimlar) to'g'ri boshqariladi

**Order Cached Fields:**
Har bir buyurtma uchun quyidagi maydonlar avtomatik yangilanadi:
- `paid_amount` - To'langan summa
- `remaining_amount` - Qolgan qarz
- `payment_status` - To'lov holati (paid, partial, unpaid)

---

### 2. Debt Ledger (DebtLedgerService)

**Qarz tarixi:**
- `debt_ledgers` jadvalidagi barcha hisoblangan yozuvlar o'chiriladi (opening balance saqlanadi)
- Har bir valyuta uchun alohida qayta yoziladi
- Xronologik tartibda qayta ishlash:
  - **Orders** → Debit (qarz oshadi)
  - **Payments** → Credit (qarz kamayadi)
  - **Order Changes** → Debit (qaytim - qarz oshadi)

**Running Balance:**
Har bir yozuv uchun joriy balans to'g'ri hisoblanadi:
```
New Balance = Previous Balance + Debit - Credit
```

## Ma'lumotlar oqimi - Misol

### Senariy: Mijoz to'lovlari qayta hisoblanmoqda

**Dastlabki ma'lumotlar:**
```
Mijoz #123 (Alisher)

Orders:
  #1: $1000 (2024-01-01, USD)
  #2: $2000 (2024-02-01, USD)

Payments:
  #1: $1200 (2024-01-15, USD)
  #2: 5,000,000 (2024-03-01, UZS)

Order Changes:
  #1: $300 qaytim (2024-02-10, USD)
```

---

### Qadam 1: PaymentAllocationService ishlaydi

```php
$this->paymentAllocationService->recalculateCustomerAllocations(123);
```

**1.1 Tozalash:**
```sql
DELETE FROM payment_allocations WHERE customer_id = 123;
```

**1.2 Bir xil valyutada taqsimlash (USD):**

Events timeline:
```
2024-01-15: Payment #1 ($1200)
2024-02-10: Change #1 ($300 qaytim → deficit)
```

Taqsimlash:
```
Payment #1 ($1200):
  → Order #1: $1000 (to'liq to'landi)
  → Order #2: $200

Deficit: $300 (qaytim tufayli)
```

**payment_allocations jadvalidagi yozuvlar:**
| payment_id | order_id | amount | amount_in_order_currency | exchange_rate |
|------------|----------|--------|--------------------------|---------------|
| 1          | 1        | 1000   | 1000                     | 1.0           |
| 1          | 2        | 200    | 200                      | 1.0           |

**1.3 Turli valyutada taqsimlash (UZS → USD):**

```
Payment #2: 5,000,000 UZS
Kurs: 12,500 UZS = 1 USD
Konversiya: 5,000,000 / 12,500 = $400

Avval deficitni qoplash: $300 (5,000,000 UZS'dan)
Qoldi: $400 - $300 = $100

Taqsimlash:
  → Order #2: $100
```

**Qo'shimcha yozuv:**
| payment_id | order_id | amount       | amount_in_order_currency | exchange_rate |
|------------|----------|--------------|--------------------------|---------------|
| 2          | 2        | 1,250,000    | 100                      | 12,500        |

**1.4 Order cached fields yangilash:**

```
Order #1:
  paid_amount = 1000
  remaining_amount = 0
  payment_status = 'paid'

Order #2:
  paid_amount = 300 (200 + 100)
  remaining_amount = 1700
  payment_status = 'partial'
```

---

### Qadam 2: DebtLedgerService ishlaydi

```php
$this->debtLedgerService->rewriteCustomerAllHistory(123);
```

**2.1 Tozalash:**
```sql
-- Opening balance saqlanadi
DELETE FROM debt_ledgers
WHERE customer_id = 123
  AND is_opening_balance = false;
```

**2.2 USD uchun qayta yozish:**

Opening balance: $0

Events:
```
2024-01-01: Order #1 → Debit $1000
2024-01-15: Payment #1 → Credit $1200
2024-02-01: Order #2 → Debit $2000
2024-02-10: Change #1 → Debit $300 (qaytim)
2024-03-01: Payment #2 → Credit $400 (konversiya qilingan)
```

**debt_ledgers jadvalidagi yozuvlar:**

| date       | type   | amount | balance | description      |
|------------|--------|--------|---------|------------------|
| 2024-01-01 | debit  | 1000   | 1000    | Savdo #1         |
| 2024-01-15 | credit | 1200   | -200    | To'lov #1        |
| 2024-02-01 | debit  | 2000   | 1800    | Savdo #2         |
| 2024-02-10 | debit  | 300    | 2100    | Qaytim #1        |
| 2024-03-01 | credit | 400    | 1700    | To'lov #2        |

**Oxirgi balans:** $1700 qarz (USD)

## Qachon foydalaniladi?

### 1. Avtomatik qayta hisoblash (Observer'lar orqali)

Observer'lar quyidagi holatlarida avtomatik chaqiriladi:

```php
// OrderPaymentObserver
public function created/updated/deleted(OrderPayment $payment)
{
    RecalculateCustomerPayments::run($payment->customer_id);
}

// OrderItemObserver
public function updated(OrderItem $item)
{
    RecalculateCustomerPayments::run($item->order->customer_id);
}

// OrderChangeObserver
public function created(OrderChange $change)
{
    RecalculateCustomerPayments::run($change->order->customer_id);
}
```

**Avtomatik ishga tushish holatlari:**
- To'lov qo'shildi, o'zgartirildi yoki o'chirildi
- Buyurtma mahsulotlari o'zgartirildi (narx, miqdor)
- Qaytim (order change) yaratildi
- Mijoz o'zgartirildi

---

### 2. Qo'lda qayta hisoblash

**Console command orqali:**

```bash
# Bitta mijoz
php artisan trade:recalculate-customer-payments 123

# Barcha mijozlar
php artisan trade:recalculate-customer-payments
```

**Service orqali:**

```php
// Controller ichida
public function recalculate(Request $request)
{
    RecalculateCustomerPayments::run($request->customer_id);

    return response()->json(['message' => 'Recalculated successfully']);
}
```

**Job orqali (queue):**

```php
// Katta hajm uchun queue'ga yuborish
dispatch(new RecalculateCustomerPayments($customerId));

// Yoki barcha mijozlar uchun
Customer::chunk(100, function($customers) {
    foreach ($customers as $customer) {
        dispatch(new RecalculateCustomerPayments($customer->id));
    }
});
```

---

### 3. Ma'lumotlar migratsiyasidan keyin

```bash
# Database qayta tiklash
php artisan migrate:fresh --seed

# Barcha mijozlar uchun qayta hisoblash
php artisan trade:recalculate-customer-payments
```

---

### 4. Data integrity muammolarini hal qilish

```php
// Noto'g'ri taqsimlashlar yoki balanslar bo'lsa
php artisan trade:recalculate-customer-payments 123
```

## Afzalliklari

### 1. Markazlashtirilgan kirish nuqtasi
- Bir joy orqali barcha to'lov ma'lumotlarini qayta hisoblash
- Kodning takrorlanishini kamaytiradi
- Consistency (izchillik) ta'minlanadi

### 2. Ko'p maqsadli foydalanish
- Console command
- Service method
- Queue job
- HTTP controller

### 3. Atomik operatsiya
- Har ikkala servis (allocation va ledger) ketma-ket ishlaydi
- To'liq qayta hisoblash yoki hech narsa

### 4. Bulk processing qo'llab-quvvatlashi
- Bitta mijoz uchun
- Barcha mijozlar uchun
- Queue orqali parallel qayta ishlash

### 5. Data integrity
- Barcha hisob-kitoblar qayta ishlanganda aniq
- Orphan records yo'q
- Running balances to'g'ri

## Best Practices

### 1. Queue'dan foydalanish (Katta hajm)

```php
// Bitta mijoz - oddiy chaqirish
RecalculateCustomerPayments::run($customerId);

// Ko'p mijozlar - queue'ga yuborish
Customer::chunk(100, function($customers) {
    foreach ($customers as $customer) {
        dispatch(new RecalculateCustomerPayments($customer->id));
    }
});
```

---

### 2. Transaction ichida chaqirish (Biror katta operatsiyaning bir qismi sifatida)

```php
DB::transaction(function() use ($customerId) {
    // Biror o'zgarishlar
    $order->update(['total' => 5000]);

    // Qayta hisoblash
    RecalculateCustomerPayments::run($customerId);
});
```

---

### 3. Error handling

```php
try {
    RecalculateCustomerPayments::run($customerId);
    $this->info('Success!');
} catch (\Exception $e) {
    $this->error('Recalculation failed: ' . $e->getMessage());
    Log::error('RecalculateCustomerPayments error', [
        'customer_id' => $customerId,
        'error' => $e->getMessage()
    ]);
}
```

---

### 4. Progress tracking (Barcha mijozlar uchun)

```php
$customers = Customer::all();
$bar = $this->output->createProgressBar($customers->count());

foreach ($customers as $customer) {
    RecalculateCustomerPayments::run($customer->id);
    $bar->advance();
}

$bar->finish();
```

## Muammolarni bartaraf qilish

### 1. Sekin ishlash

**Sabab:**
- Katta hajmdagi ma'lumotlar
- Eager loading yo'q
- Ko'p mijozlar uchun

**Yechim:**

```php
// Queue'dan foydalanish
dispatch(new RecalculateCustomerPayments($customerId))->onQueue('heavy-operations');

// Chunk processing
Customer::chunk(50, function($customers) {
    foreach ($customers as $customer) {
        dispatch(new RecalculateCustomerPayments($customer->id));
    }
});
```

---

### 2. Memory exceeded (Xotira tugadi)

**Sabab:**
- Barcha mijozlarni bir vaqtda yuklash

**Yechim:**

```php
// Chunk ishlatish
Customer::chunk(100, function($customers) {
    foreach ($customers as $customer) {
        RecalculateCustomerPayments::run($customer->id);

        // Free memory
        gc_collect_cycles();
    }
});
```

---

### 3. Balanslar hali ham noto'g'ri

**Tekshirish:**
1. Opening balance to'g'ri o'rnatilgan
2. Barcha orders/payments/changes mavjud
3. Currency rates mavjud
4. Soft deleted yozuvlar

**Yechim:**

```bash
# Qayta urinish
php artisan trade:recalculate-customer-payments 123

# Loglarni tekshirish
tail -f storage/logs/laravel.log
```

## Umumiy senariolar

### 1. Mijoz ma'lumotlari import qilingandan keyin

```bash
# Import
php artisan import:customers customers.csv

# Qayta hisoblash
php artisan trade:recalculate-customer-payments
```

---

### 2. Bulk ma'lumot o'zgarishlaridan keyin

```php
// Barcha buyurtmalarga chegirma berish
Order::where('date', '>=', '2024-01-01')->update(['discount' => 100]);

// Tegishli mijozlar uchun qayta hisoblash
$customerIds = Order::where('date', '>=', '2024-01-01')
    ->pluck('customer_id')
    ->unique();

foreach ($customerIds as $customerId) {
    RecalculateCustomerPayments::run($customerId);
}
```

---

### 3. Database restore'dan keyin

```bash
# Database qayta tiklash
pg_restore -d sam_trade backup.sql

# Barcha taqsimlashlarni qayta hisoblash
php artisan trade:recalculate-customer-payments
```

---

### 4. Scheduled maintenance (Haftalik/Oylik)

```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    // Har hafta yakshanba kuni barcha mijozlar uchun
    $schedule->command('trade:recalculate-customer-payments')
        ->weekly()
        ->sundays()
        ->at('02:00');
}
```

## Boshqa action'lar bilan farqi

| Action                         | Vazifa                                    | Qachon ishlatiladi              |
|--------------------------------|-------------------------------------------|---------------------------------|
| RecalculateCustomerPayments    | **To'liq qayta hisoblash** (allocation + ledger) | Har qanday o'zgarishdan keyin |
| AllocateCustomerPayments       | **Faqat allocation** (FIFO taqsimlash)   | Deprecated, ishlatilmaydi       |
| RewriteCustomerHistory         | **Faqat debt ledger**                    | Faqat ledger muammolari uchun   |

**Tavsiya:** Har doim `RecalculateCustomerPayments` ishlatish, chunki u har ikkala servisni to'g'ri tartibda chaqiradi.

## Xulosa

`RecalculateCustomerPayments` action - bu SAM-TRADE tizimida mijoz to'lovlari va qarzlarini to'liq qayta hisoblash uchun markaziy va ishonchli vosita. U PaymentAllocationService va DebtLedgerService'ni koordinatsiya qilib, barcha hisob-kitoblarning aniq va izchil bo'lishini ta'minlaydi.

**Muhim eslatma:**
- Observer'lar avtomatik chaqirilganligi uchun qo'lda chaqirish odatda kerak emas
- Faqat bulk operatsiyalar, import, yoki data integrity muammolarida qo'lda ishlatish tavsiya etiladi
- Katta hajm uchun queue'dan foydalanish shart

**Qisqacha:**
- ✅ **Bitta mijoz:** `RecalculateCustomerPayments::run($id)`
- ✅ **Barcha mijozlar:** `php artisan trade:recalculate-customer-payments`
- ✅ **Queue:** `dispatch(new RecalculateCustomerPayments($id))`
