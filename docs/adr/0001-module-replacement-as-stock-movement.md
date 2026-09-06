# Замена модуля sklad qoldig'ida alohida harakat turi sifatida

Qurilma moduli almashtirilganda u boshqa Товар'ga o'tadi, sklad qoldig'i esa (`warehouse_balances`) barcha hujjatlarning UNION'idan (`CalculateWarehouseBalanceFromDate`) qayta hisoblanadi. Biz Замена модуля'ni alohida hujjat (`module_replacements` + `module_replacement_devices`, har qatorda `from_model_id`/`to_model_id`) sifatida saqlab, qoldiq SQL'iga ikki oyoq qo'shishga qaror qildik: eski Товар minus, yangi Товар plyus (xuddi `warehouse_transfers` dagi from/to kabi).

## Considered Options

- **Avtomatik Приход + Расход hujjatlari yaratish** (rad etildi): Приход ro'yxati sun'iy yozuvlar bilan ifloslanadi, `receipt_devices` orqali qurilma statusi hisoblash (`RecalculateDeviceStatuses`) chalkashadi, Приход'dagi `cost` ma'nosi buziladi, o'chirish/tiklashda ikki hujjatni sinxron tutish kerak bo'ladi.
- **Faqat `devices.model_id` ni o'zgartirish, qoldiqqa tegmaslik** (rad etildi): eski Товар qoldig'i haqiqatdan ko'p, yangisiniki kam bo'lib qoladi.

## Consequences

- `CalculateWarehouseBalanceFromDate` SQL'iga yangi manba qo'shiladi; `warehouse_balances` shu hujjat sanasidan qayta hisoblanadi.
- Hujjat o'chirilganda qatorlardagi `from_model_id` orqali qurilma va Коробка eski Товар'ga qaytariladi.
