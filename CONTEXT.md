# SAM-TRADE (Trade / Inventory)

Hisoblagich (счётчик) va konsentratorlarni skladga qabul qilish, saqlash va sotish konteksti. Har bir qurilma zavod barcode'i bilan dona-dona kuzatiladi, sklad qoldig'i esa tovar (Товар) bo'yicha yuritiladi.

## Language

### Qurilma va tovar

**Устройство**:
Zavod barcode'i (`02...`) bilan dona-dona kuzatiladigan bitta jihoz (hisoblagich yoki konsentrator). Har doim bitta Товар'ga tegishli.
_Avoid_: девайс, прибор, dona (kodda emas)

**Товар**:
Sklad qoldig'i va narx yuritiladigan qurilma turi (masalan «1-Фазный MA110U-GPRS»). Bir Товар ko'plab Устройство'larni birlashtiradi.
_Avoid_: модель, item, good (matnda)

**Категория товара**:
Tovarlarni biznes ma'nosi bo'yicha guruhlaydigan, nomi takrorlanmas, yassi ro'yxatdagi tasnif.
_Avoid_: free-form category, product type, тип товара

**Коробка**:
Bir turdagi qurilmalarni saqlovchi quti; o'z barcode'i (`C...`) bor. Bir Коробка har doim bitta Товар'ga tegishli.
_Avoid_: пакет, упаковка, package (matnda)

**Модуль**:
Qurilma ichidagi aloqa moduli turi: PLC, RF yoki GPRS. Zavod barcode'ining 6-belgisida kodlangan (0=PLC, 8=RF, 9=GPRS).
_Avoid_: антенна, элемент, тип связи

**Ключ модели**:
Zavod barcode'idan olinadigan `{фаза}_{модуль}` juftligi (masalan `1_9`). Har bir kalitga Стандарт va Модифицированный Товар mos keladi.
_Avoid_: faza/modul kaliti, map key

**Стандарт**:
Qurilma zavoddan kelganida tegishli bo'ladigan Товар; barcode'dan (Ключ модели) avtomatik aniqlanadi.
_Avoid_: заводская модель, базовая модель, стандартное устройство

**Модифицированный**:
Замена модуля'dan keyin qurilma o'tadigan Товар. Kalitda bitta Товар bo'lsa, u ham Стандарт, ham Модифицированный hisoblanadi.
_Avoid_: вариант, изменённый, переоборудованный

### Harakatlar

**Приход**:
Qurilmalarni (korobka yoki dona) skladga qabul qilish hujjati. Qurilma shu yerda Стандарт Товар sifatida yoziladi.
_Avoid_: поступление, receipt (matnda)

**Продажа**:
Mijozga qurilmalarni sotish (buyurtma). Sotuvda qurilma o'zining joriy Товар'i bo'yicha sotiladi.
_Avoid_: заказ (hujjat sifatida), order (matnda)

**Замена модуля**:
Skladdagi qurilmaning Модуль'i (yoki boshqa elementi) almashtirilib, u boshqa Товар'ga (Модифицированный) o'tkaziladigan hujjat. Eski Товар qoldig'i kamayadi, yangisi oshadi.
_Avoid_: модификация, переоборудование, конверсия, almashtirish

**Возврат**:
Sotilgan qurilmani qaytarib olish hujjati (yaroqli yoki брак).
_Avoid_: возврат товара, refund
