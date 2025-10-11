# PaymentAllocationService Dokumentatsiyasi

## Umumiy ko'rinish
`PaymentAllocationService` - Trade modulidagi asosiy servis bo'lib, **FIFO (First In, First Out - Birinchi kirdi, Birinchi chiqdi)** prinsipi asosida to'lovlarni taqsimlashni boshqaradi. Bu servis mijozlarning to'lovlarini eng eski qarzlariga birinchi bo'lib tizimli ravishda taqsimlashni ta'minlaydi va bir nechta buyurtmalar hamda valyutalar bo'yicha qarzlarni aniq kuzatib boradi.

## Asosiy tushunchalar

### 1. FIFO Taqsimlash
To'lovlar xronologik tartibda buyurtmalarga taqsimlanadi:
- Eng eski buyurtmalar birinchi bo'lib to'lov oladi
- Buyurtma to'liq to'langandan keyin, qolgan to'lov keyingi eng eski buyurtmaga o'tadi
- Jarayon to'lov tugaguncha yoki barcha buyurtmalar to'langunga qadar davom etadi

### 2. Ko'p valyuta qo'llab-quvvatlash
Servis turli valyutalardagi to'lovlar va buyurtmalarni boshqaradi:
- Bir xil valyutadagi taqsimlashlar birinchi bo'lib ishlov beriladi (konversiya kerak emas)
- Turli valyutalar orasidagi taqsimlashlar alohida kurs konversiyasi bilan amalga oshiriladi
- Har bir valyuta o'zining FIFO navbatini saqlaydi

### 3. Deficit boshqaruvi (Buyurtma o'zgarishlari/Qaytimlar)
Mijozga pul qaytarilganda (buyurtma o'zgarishlari), bu deficit yaratadi:
- Deficitlar buyurtmalarga taqsimlashdan oldin kelajakdagi to'lovlar tomonidan qoplanishi kerak
- Qaytimlar bo'lganda aniq balansni ta'minlaydi

## Arxitektura

```
PaymentAllocationService
├── recalculateCustomerAllocations()  // Asosiy kirish nuqtasi
├── processPaymentsForCurrency()      // Bir valyuta ichida FIFO
├── processCrossCurrencyPayments()    // Turli valyutalar bilan ishlash
├── calculateOrderNeed()              // Buyurtmaning qolgan summasi
├── buildEventsForCurrency()          // To'lovlar/o'zgarishlar xronologiyasi
├── createAllocation()                // Taqsimlash yozuvini yaratish
└── deleteCustomerAllocations()       // Taqsimlashlarni tozalash
```

## Asosiy metodlar

### `recalculateCustomerAllocations(int $customerId)`
Mijoz uchun butun FIFO taqsimlash jarayonini boshqaradigan asosiy metod.

**Jarayon:**
1. Mavjud taqsimlashlarni o'chirish (yangi hisoblash)
2. Barcha mijoz buyurtmalarini mahsulotlar, to'lovlar va o'zgarishlar bilan yuklash
3. Buyurtmalarni valyuta bo'yicha guruhlash
4. Avval bir xil valyutadagi taqsimlashlarni qayta ishlash
5. Turli valyutalar orasidagi taqsimlashlarni boshqarish
6. Hammasi database tranzaksiyasida o'ralgan

**Misol:**
```php
$service->recalculateCustomerAllocations(123);
// 123-mijoz uchun barcha to'lov taqsimlashlarini qayta hisoblaydi
```

### `processPaymentsForCurrency()`
Bitta valyuta ichida FIFO taqsimlashni amalga oshiradi.

**Algoritm:**
```php
// 1. Voqealar xronologiyasini yaratish (to'lovlar va o'zgarishlar)
$events = [
    ['type' => 'payment', 'date' => '2024-01-01', 'amount' => 1000],
    ['type' => 'change',  'date' => '2024-01-15', 'amount' => 200],  // Qaytim
    ['type' => 'payment', 'date' => '2024-02-01', 'amount' => 500],
];

// 2. Voqealarni xronologik tartibda qayta ishlash
foreach ($events as $event) {
    if ($event['type'] === 'change') {
        $deficit += $event['amount'];  // Deficitga qo'shish
        continue;
    }

    // To'lov: avval deficitni qoplash, keyin buyurtmalarga taqsimlash
    $remaining = $event['amount'];

    // Avval deficitni qoplash
    if ($deficit > 0) {
        $offset = min($remaining, $deficit);
        $deficit -= $offset;
        $remaining -= $offset;
    }

    // Qolganini buyurtmalarga taqsimlash
    foreach ($orders as $order) {
        $need = calculateOrderNeed($order);
        $allocate = min($remaining, $need);
        // Taqsimlash yozuvini yaratish
        $remaining -= $allocate;
    }
}
```

### `processCrossCurrencyPayments()`
Buyurtmadan farq qiladigan valyutalardagi to'lovlarni boshqaradi.

**Xususiyatlari:**
- Konversiya uchun CurrencyRateService'dan foydalanadi
- Har bir taqsimlash uchun ayirboshlash kursini hisoblaydi
- Asl va konversiya qilingan summalarni saqlaydi

## Ma'lumotlar oqimi misoli

### Senariy: Ko'p buyurtmali mijoz

**Boshlang'ich holat:**
```
Buyurtma #1: $1000 (2024-01-01) - To'lanmagan
Buyurtma #2: $2000 (2024-02-01) - To'lanmagan
Buyurtma #3: $500  (2024-03-01) - To'lanmagan
```

**To'lov #1: $1200 (2024-01-15)**
```
→ Buyurtma #1 ga $1000 taqsimlandi (to'liq to'landi)
→ Buyurtma #2 ga $200 taqsimlandi (qisman)
Natija:
  Buyurtma #1: To'langan
  Buyurtma #2: $1800 qoldi
  Buyurtma #3: $500 qoldi
```

**O'zgarish/Qaytim: $300 (2024-02-10)**
```
→ $300 deficit yaratildi
→ Darhol qayta taqsimlash yo'q
```

**To'lov #2: $1000 (2024-03-01)**
```
→ Birinchi $300 deficitni qoplaydi
→ Qolgan $700 Buyurtma #2 ga taqsimlanadi
Natija:
  Buyurtma #1: To'langan
  Buyurtma #2: $1100 qoldi
  Buyurtma #3: $500 qoldi
```

## Ma'lumotlar bazasi tuzilishi

### payment_allocations jadvali
```sql
payment_allocations
├── id
├── payment_id              // Manba to'lov
├── order_id                // Maqsad buyurtma
├── customer_id             // Mijoz (majburiy)
├── amount                  // To'lov valyutasidagi summa
├── amount_in_order_currency // Konversiya qilingan summa
├── currency_id             // To'lov valyutasi
├── exchange_rate           // Ishlatilgan konversiya kursi
├── allocation_date         // Taqsimlash sanasi
├── allocation_type         // 'payment', 'adjustment', va h.k.
├── created_by              // Yaratgan foydalanuvchi
└── timestamps
```

## Boshqa servislar bilan integratsiya

### 1. OrderService
- Taqsimlashdan keyin buyurtma kesh maydonlarini yangilaydi
- Buyurtmalar uchun umumiy summalarni hisoblaydi

### 2. DebtLedgerService
- Mijoz qarz tarixini kuzatadi
- Joriy balanslarni saqlaydi

### 3. CurrencyRateService
- Turli valyutalar orasidagi taqsimlashlar uchun ayirboshlash kurslarini beradi
- Sana bo'yicha tarixiy kurslarni qidirish

## Observer'larda foydalanish

### OrderPaymentObserver
```php
public function created(OrderPayment $payment) {
    if ($customerId) {
        // Barcha taqsimlashlarni qayta hisoblash
        $this->paymentAllocationService->recalculateCustomerAllocations($customerId);
        // Buyurtma keshlarini yangilash
        $this->updateCustomerOrders($customerId);
    }
}
```

### OrderItemObserver
```php
public function updated(OrderItem $item) {
    if ($order->customer_id) {
        // Buyurtma summasi o'zgardi, taqsimlashlarni qayta hisoblash
        $this->paymentAllocationService->recalculateCustomerAllocations($order->customer_id);
    }
}
```

## Afzalliklari

1. **Avtomatlashtirilgan qarz boshqaruvi**
   - Qo'lda taqsimlash kerak emas
   - Har doim eng eski qarzlarga birinchi taqsimlaydi

2. **Ko'p valyuta qo'llab-quvvatlashi**
   - Murakkab valyuta senariylari bilan ishlaydi
   - Aniq ayirboshlash kurs kuzatuvi

3. **Audit izi**
   - Har bir taqsimlash yoziladi
   - To'lov taqsimoti to'liq tarixi

4. **Deficit boshqaruvi**
   - Qaytimlar va qaytarishlarni to'g'ri boshqaradi
   - Aniq mijoz balansini saqlaydi

5. **Ishlash samaradorligi**
   - Tranzaksiyalarda paketli qayta ishlash
   - Samarali ma'lumotlar bazasi so'rovlari
   - Keshlangan hisoblamalar

## Eng yaxshi amaliyotlar

### 1. Har doim tranzaksiyalar ichida foydalaning
```php
DB::transaction(function() {
    $service->recalculateCustomerAllocations($customerId);
});
```

### 2. Har qanday o'zgarishdan keyin qayta hisoblang
- Buyurtma elementlari o'zgardi → Qayta hisoblash
- To'lov qo'shildi/yangilandi/o'chirildi → Qayta hisoblash
- Buyurtma o'zgarishi (qaytim) → Qayta hisoblash
- Mijoz o'zgardi → Eski va yangi uchun qayta hisoblash

### 3. Taqsimlashdan keyin buyurtma keshlarini yangilang
```php
// Qayta hisoblashdan keyin
foreach ($customer->orders as $order) {
    $orderService->updateCachedFields($order);
}
```

## Umumiy senariolar

### 1. Yangi to'lov qo'shildi
```php
// OrderPaymentObserver'da
$this->paymentAllocationService->recalculateCustomerAllocations($customerId);
```

### 2. Buyurtma summasi o'zgardi
```php
// OrderItemObserver'da
$this->debtLedgerService->updateOrderDebit($order);
$this->paymentAllocationService->recalculateCustomerAllocations($customerId);
```

### 3. Qaytim berildi
```php
// OrderChangeObserver'da
// Qaytim FIFO'da deficit yaratadi
$this->paymentAllocationService->recalculateCustomerAllocations($customerId);
```

### 4. Qo'lda qayta hisoblash
```php
// Konsol buyrug'i
php artisan trade:allocate-customer-payments-fifo 123
```

## Potentsial muammolar

### Mumkin bo'lgan muammo: Taqsimlashlar kutilgandek mos kelmasligi
**Oldini olish uchun tekshiring:**
1. Buyurtma sanalari to'g'ri kiritilganligini
2. To'lov sanalari to'g'ri kiritilganligini
3. Valyuta konversiyalari aniqligini
4. Yetim taqsimlashlar mavjud emasligini

### Mumkin bo'lgan muammo: Ishlash samaradorligining pastligi
**Oldini olish uchun:**
1. Katta hajmdagi ma'lumotlarni kichikroq paketlarda qayta ishlang
2. customer_id, date ustunlariga ma'lumotlar bazasi indekslarini qo'shing
3. Katta hajmli operatsiyalar uchun queue'dan foydalaning

### Mumkin bo'lgan muammo: Qaytimdan keyin noto'g'ri balans
**Oldini olish uchun tekshiring:**
1. Buyurtma o'zgarishi to'g'ri yozilganligini
2. Deficit hisobi to'g'ri hisoblanayotganini
3. O'zgarishdan keyin qayta hisoblash ishga tushirilganligini

## Kelajakdagi yaxshilanishlar

1. **Qisman taqsimlash nazorati**
   - Maxsus to'lovlar uchun FIFO'ni qo'lda bekor qilishga ruxsat berish

2. **Ustuvorlikka asoslangan taqsimlash**
   - Yuqori ustuvorlikli buyurtmalar birinchi to'lov oladi

3. **Taqsimlash shablonlari**
   - Har bir mijoz uchun oldindan belgilangan taqsimlash qoidalari

4. **Real vaqt bildirnomalari**
   - Buyurtmalar to'liq to'langanda ogohlantirish
   - Taqsimlash o'zgarishlarida xabardor qilish

5. **Ommaviy qayta ishlash**
   - Katta mijozlar uchun queue asosidagi qayta ishlash
   - Turli mijozlar uchun parallel qayta ishlash