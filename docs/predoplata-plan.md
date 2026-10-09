# Предоплата: mijoz pulining sotuvlarga o'zi yopilishi — amalga oshirish rejasi

Holat: implementatsiya yakunlandi; `CustomerPrepaymentTest` — 25 test (117 assertion), butun to'plam o'tdi. Mahalliy bazada barcha mijozlar sinov tariqasida qayta hisoblandi (tranzaksiya bekor qilindi, 4-bo'lim). Production'da qayta hisoblash hali bajarilmagan. Branch: `predoplata`.

Maqsad: mijoz oldindan pul tashlab ketsa va keyin tovar olsa, o'sha pul keyingi Продажа'ni o'zi yopsin. To'lov sotuvdan oldin yoki keyin kiritilgani natijani o'zgartirmasin: sotuvlar darajasidagi «оплачено / долг / статус оплаты» har doim mijozning qarz daftaridagi balansiga mos chiqsin.

Atamalar:

- **Продажа** — [CONTEXT.md](../CONTEXT.md) bo'yicha (kodda `Order`).
- **Оплата** — mijozdan olingan pul (`OrderPayment`). Sotuvga bog'langan (`order_id` bor, sotuv oynasidan kiritiladi) yoki bog'lanmagan (`order_id` yo'q, mijoz sahifasidan kiritiladi) bo'ladi.
- **Сдача** — sotuv bo'yicha mijozga qaytarilgan pul (`OrderChange`).
- **Счёт клиента** — mijozning hech bir sotuvga biriktirilmagan puli; har valyuta uchun alohida.
- **Предоплата** — Счёт клиента'da ochiq sotuvlardan ortib qolgan pul (qarz daftarida manfiy balans).
- **Qarz daftari** — `debt_ledgers`: sotuv va сдача — debit, оплата — credit.
- **Taqsimot** — `payment_allocations`: qaysi pul qaysi sotuvni yopgani.

## 0. Qarorlar

### 0.1 Foydalanuvchi javoblari

| № | Savol | Javob |
|---|---|---|
| 1 | Pul berilayotganda nima olinishi ma'lummi | Yo'q, mijoz shunchaki hisobiga tashlab ketadi |
| 2 | Предоплата keyingi sotuvga qanday yopiladi | O'zi yopiladi, kassir tanlamaydi |
| 3 | Предоплата'ni pul qilib qaytarish | Kerak emas, hisobga olinmaydi |
| 4 | Valyutalar | Hozirgidek kesishmaydi |
| 5 | Sotuv oynasida sotuv summasidan ko'p to'lov (сдача'siz) | Ortig'i Счёт клиента'ga o'tadi va o'zi yopadi |

5-javob avvalgi «#178 to'lov ortig'i #205 sotuvga ketmasin» cheklovini bekor qiladi.

### 0.2 Texnik qarorlar (Claude tavsiyasi)

- Taqsimot — **hosila ma'lumot**. U mijoz bo'yicha har safar to'liq qayta quriladi; qisman (sanadan boshlab) qayta qurish olib tashlanadi.
- Taqsimotning pul tomoni **qarz daftari yozuvlaridan** o'qiladi (to'lov credit'lari, сдача debit'lari, boshlang'ich credit). Sabab: valyuta konvertatsiyasi bir joyda (qarz daftarida) qoladi va sotuvlar qoldig'i balansdan hech qachon ajrab ketmaydi.
- Qarz daftarining o'zi hozirgidek sanadan boshlab qayta hisoblanadi; faqat topilgan ikki nuqson tuzatiladi (2.3).
- Sotuvning `paid_amount`, `remaining_amount`, `payment_status` ustunlari taqsimot qayta qurilganda birga yoziladi.
- Yangi jadval, ustun yoki migratsiya **kerak emas**.
- `allocation_type = 'change'` qatorlari endi yaratilmaydi: сдача to'g'ridan-to'g'ri hisobga olinadi.
- Boshlang'ich **qarz** (opening debit) taqsimotda qatnashmaydi — hozirgidek faqat mijoz balansida turadi. Счёт клиента puli sotuvlarni yopadi, boshlang'ich qarzni emas.

## 1. Hozirgi holat va nuqsonlar

Mahalliy `sam_trade` bazasida o'lchangan (2026-10-09):

- 633 ta sotuvda qoldiq 0, lekin `payment_status = unpaid`.
- 284 ta sotuvda `paid_amount > 0`, lekin birorta taqsimot qatori yo'q.
- 82 ta (mijoz, valyuta) juftligidan 26 tasida ochiq sotuvlar qoldig'i balansga mos emas (kutilgan jami ≈ 1,59 mlrd, amalda ≈ 4,07 mlrd).
- 91 ta sotuvda sotuvga bog'langan to'lov sotuv summasidan ko'p (сдача'siz).
- Sotuv #1138: mijozi almashtirilgan, eski mijozning qarz daftarida yozuvi qolib ketgan.

Sabablar (kod):

1. `CustomerAccountingService::clearAccountingFromDate` taqsimot qatorlarini o'chiradi, lekin sotuvning `paid_amount`'ini tiklamaydi. `PaymentAllocationService::allocatePaymentFIFO` esa shu eski qiymatga qarab sotuvni «to'langan» deb o'tkazib yuboradi.
2. Taqsimot yo'li `payment_status`'ni yangilamaydi; `OrderService::calculatePaidFromAllocations` faqat `amount_in_order_currency`'ni qo'shadi, u esa bir valyutali taqsimotda bo'sh.
3. Avto-yopish o'chirilgan (`CustomerAccountingService::processAccountingOperations`, `case 'order'`), shuning uchun sotuvdan oldin kiritilgan pul unga yopilmaydi.
4. `OrderObserver::updated` avval `updateCachedFields` (ichida `saveQuietly`) ni chaqiradi; shundan keyin `handleOrderUpdated` eski mijoz va eski sanani ko'ra olmaydi.

## 2. Yechim

### 2.1 Qoidalar

Har mijoz va har valyuta uchun alohida:

1. **O'z sotuvi birinchi.** Sotuvga bog'langan to'lov avval o'z sotuvini yopadi. Sotuvga kerak summa = sotuv summasi − скидка + shu sotuvning сдача'lari.
2. **Счёт клиента.** Quyidagilar Счёт клиента'ga tushadi: bog'langan to'lovning ortig'i, bog'lanmagan to'lovlar, boshlang'ich предоплата (opening credit), o'chirilgan sotuvga bog'langan to'lov.
3. **Eng eski sotuv birinchi.** Счёт клиента puli shu valyutadagi ochiq sotuvlarni sana (keyin id) bo'yicha eng eskisidan yopadi. Pul sotuvdan oldin yoki keyin kelgani ahamiyatsiz.
4. **Pul navbati.** Счёт клиента ichida pul ham sana bo'yicha sarflanadi: avval boshlang'ich предоплата, keyin to'lovlar.
5. **Valyuta.** Счёт клиента valyutalari kesishmaydi. Boshqa valyutadagi sotuvga bog'lab kiritilgan to'lov (mavjud imkoniyat) qarz daftarida sotuv valyutasiga o'giriladi va shu valyutada hisoblanadi.
6. **Sotuv holati.** `paid_amount` = sotuvga taqsimlangan pul − сдача; `remaining_amount` = summa − скидка − `paid_amount`; `payment_status`: qoldiq yo'q → `paid`, qisman → `partial`, aks holda `unpaid`.

Natijada har (mijoz, valyuta) uchun: ochiq sotuvlar qoldig'i yig'indisi = max(balans − boshlang'ich qarz, 0).

### 2.2 Misollar

| Holat | Natija |
|---|---|
| 01.10 оплата 10 mln (bog'lanmagan), 05.10 sotuv 6 mln | Sotuv to'langan; предоплата 4 mln |
| O'sha holat + 08.10 sotuv 7 mln | Ikkinchi sotuv: 4 mln to'langan, 3 mln qarz |
| Sotuv 100, shu sotuvga оплата 120, сдача 20 | Sotuv to'langan; Счёт клиента'ga hech narsa o'tmaydi |
| Sotuv A 100 (to'lanmagan), sotuv B 50 ga оплата 80 | B to'langan; 30 ortig'i A ga: A da 70 qarz |
| Sotuv 100 UZS, bog'lanmagan оплата 100 USD | Sotuv to'lanmagan; USD предоплата 100 |
| Предоплата yopgan to'lov o'chirildi | Sotuv yana to'lanmagan |

### 2.3 Kod o'zgarishlari

- `PaymentAllocationService` — qayta yoziladi: bitta ochiq metod `rebuildForCustomer(int $customerId)`. Mijozning sotuvlari va qarz daftari yozuvlarini o'qiydi, 2.1 qoidalari bo'yicha taqsimotni xotirada hisoblaydi, mijozning eski taqsimot qatorlarini o'chirib yangisini yozadi, o'zgargan sotuvlarning `paid_amount` / `remaining_amount` / `payment_status`'ini yangilaydi. Eski `allocatePayment`, `allocatePaymentFIFO`, `allocateCreditToOrder`, `allocateOrderChange` olib tashlanadi.
- `CustomerAccountingService` — `processAccountingOperations` faqat qarz daftarini yozadi, oxirida `rebuildForCustomer` chaqiriladi; `clear*` metodlari taqsimotga tegmaydi. `handleOrderUpdated` eski mijoz va eski sanani parametr sifatida oladi; `handlePaymentUpdated` to'lovning eski mijozini ham qayta hisoblaydi.
- `OrderObserver::updated` — eski `customer_id` va `date` `updateCachedFields`'dan oldin o'qib olinadi.
- `OrderService::calculatePaidFromAllocations` — taqsimot summasi − сдача (2.1-qoida, 6-band) bilan bir xil formulaga keltiriladi.
- `OrderInfolist` — «Финансовая информация» bo'limiga «Из оплат клиента» qatori: shu sotuvga Счёт клиента'dan yopilgan summa (0 bo'lsa ko'rinmaydi).

## 3. Testlar

`Modules/Trade/tests/Feature/CustomerPrepaymentTest.php` (Pest), avval yoziladi:

- предоплата keyin yaratilgan sotuvni yopadi; ortig'i предоплата bo'lib qoladi;
- предоплата bir nechta sotuvga eng eskisidan boshlab yopiladi, yetmagani qarz bo'lib qoladi;
- to'lov sotuvdan keyin kiritilsa ham natija bir xil (FIFO);
- bir kunda kiritilgan to'lov va sotuv tartibdan qat'i nazar yopiladi;
- bog'langan to'lov ortig'i eski qarzni va keyingi sotuvni yopadi;
- bog'langan to'lov + сдача: sotuv to'langan, ortiqcha yo'q;
- to'langan sotuvga keyin сдача berilsa, sotuv qarzga qaytadi;
- valyutalar kesishmaydi; boshqa valyutada bog'langan to'lov sotuv valyutasiga o'giriladi;
- boshlang'ich предоплата sotuvni yopadi; boshlang'ich qarz taqsimotda qatnashmaydi;
- to'lov o'chirilsa / summasi kamaytirilsa sotuv qayta ochiladi;
- sotuv o'chirilsa uning puli boshqa sotuvga o'tadi;
- sotuv mijozi yoki sanasi o'zgarsa qarz daftarida ortiqcha yozuv qolmaydi;
- to'liq qayta hisoblash (`RecalculateCustomerPayments`) natijani o'zgartirmaydi;
- har holatda: ochiq sotuvlar qoldig'i = max(balans − boshlang'ich qarz, 0).

## 4. Joriy etish

1. Deploy'dan keyin barcha mijozlar bir marta qayta hisoblanadi: `php artisan trade:recalculate-customer-payments`. Bu taqsimot qatorlarini va sotuvlarning `paid_amount` / `remaining_amount` / `payment_status`'ini qayta yozadi.
2. Qayta hisoblashdan keyin ko'p eski sotuvlarning qoldig'i o'zgaradi (1-bo'limdagi nomuvofiqliklar yopiladi) — bu kutilgan natija.
3. Mijoz balanslari o'zgarmaydi, ikki holatdan tashqari: (a) boshqa valyutada sotuvga bog'langan to'lovlar **joriy** kurs jadvali bo'yicha qayta o'giriladi — to'lovdan keyin kurs tahrirlangan bo'lsa summa o'zgaradi; (b) mijozi almashtirilgan sotuvdan eski mijozda qolib ketgan yozuvlar o'chadi.
4. Buyruq ishlatilmasa ham tizim o'zini tuzatadi: mijozga tegishli har bir yangi amal (sotuv, to'lov, сдача) shu mijozning taqsimotini to'liq qayta quradi.
5. `trade:recalculate-debt-ledgers` (eski buyruq) ishlatilmaydi: u boshlang'ich balanslarni ham o'chiradi.

Mahalliy `sam_trade` bazasida sinov (2026-10-09, tranzaksiya ichida, keyin bekor qilingan):

| Ko'rsatkich | Oldin | Keyin |
|---|---|---|
| Qoldig'i balansga mos kelmaydigan (mijoz, valyuta) juftliklari | 26 / 82 | 0 / 82 |
| `payment_status` qoldiqqa mos kelmaydigan sotuvlar | 696 | 0 |
| `paid_amount` taqsimotga mos kelmaydigan sotuvlar | 316 | 0 |
| Ochiq sotuvlar qoldig'i, UZS | 4 065 214 000 | 1 590 977 000 |
| Sotuvlar: paid / partial / unpaid | 125 / 23 / 716 | 827 / 11 / 26 |
| O'zgargan mijoz balansi | — | 1 ta: mijoz #63, +60 000 UZS (3-band, a) |

Vaqt: barcha 87 mijoz — 10,8 s; eng katta mijoz (#1, 208 sotuv) uchun taqsimotni qayta qurish — 0,09 s, 4 ta so'rov.

## 5. Bu rejaga kirmaydi

- Предоплата'ni mijozga pul qilib qaytarish.
- Kassirning предоплата'ni qaysi sotuvga yopishni qo'lda tanlashi.
- Sotuv oynasida mijozning joriy предоплата'sini ko'rsatish (keyingi qadam bo'lishi mumkin).
- Boshlang'ich qarzni FIFO bo'yicha birinchi yopish.
- Valyutalar orasida avtomatik konvertatsiya.
