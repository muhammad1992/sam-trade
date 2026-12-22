# SAM-TRADE (Trade / Inventory)

Hisoblagich (счётчик) va konsentratorlarni skladga qabul qilish, saqlash va sotish konteksti. Har bir qurilma zavod barcode'i bilan dona-dona kuzatiladi, sklad qoldig'i esa tovar (Товар) bo'yicha yuritiladi.

## Language

### Qurilma va tovar

**Устройство**:
Zavod barcode'i (`02...`) bilan dona-dona kuzatiladigan bitta jihoz (hisoblagich yoki konsentrator). Har doim bitta Товар'ga tegishli.
_Avoid_: девайс, прибор, dona (kodda emas)

**Заводской номер**:
Qurilmani tanituvchi zavod raqami; skaner o'qiydigan zavod barcode'i aynan shu qiymatni ifodalaydi.
_Avoid_: tovar soni, korobka raqami

**Статус устройства**:
Zavod raqami bilan kuzatiladigan qurilmaning umumiy joriy holati; aniq skladga ajratilmaydi. Tovar miqdoridan mustaqil yuritiladi: qurilma holatini belgilashning o'zi miqdorni o'zgartirmaydi.
_Avoid_: qoldiq, tovar miqdori

**Товар**:
Sklad qoldig'i va narx yuritiladigan mahsulot turi: qurilma turlari (masalan «1-Фазный MA110U-GPRS») ham, modul va avtomat kabi butlovchilar ham kiradi. Qurilma turi bo'lgan bir Товар ko'plab Устройство'larni birlashtiradi.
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

**Подтверждение наличия**:
Qurilmani zavod raqami bo'yicha skanlab, korobka bilan yoki korobkasiz mavjudligini qayd etish; band qurilmaning bandligi saqlanadi, qolgan holatlar skladda mavjud holatga o'tadi. Yangi kirim hisoblanmaydi va tovar miqdorini o'zgartirmaydi.
_Avoid_: qayta kirim, qo'shimcha приход

**Отмена подтверждения наличия**:
Butun mavjudlik tasdig'ining ta'sirini bekor qilib, qurilmalarning oldingi holati va tegishli bog'lanishlarini tiklash. Undagi biror qurilmada keyingi bog'liq amal mavjud bo'lsa, avval o'sha amal bekor qilinadi.
_Avoid_: tarixni o'chirish, qayta kirim

**История устройства**:
Qurilma bilan bajarilgan amallar va uning avvalgi sotuvlarini saqlovchi tarix. Tarixda saqlangan eski sotuv qurilmaning hozirgi bandligi yoki sotilganligini o'z-o'zidan bildirmaydi.
_Avoid_: joriy status, aktiv rezerv

**Приход**:
Qurilmalarni (korobka yoki dona) skladga qabul qilish hujjati. Qurilma shu yerda Стандарт Товар sifatida yoziladi.
_Avoid_: поступление, receipt (matnda)

**Продажа**:
Mijozga qurilmalarni sotish (buyurtma). Sotuvda qurilma o'zining joriy Товар'i bo'yicha sotiladi.
_Avoid_: заказ (hujjat sifatida), order (matnda)

**Замена модуля**:
Skladdagi qurilmaning Модуль'i (yoki boshqa elementi) almashtirilib, u boshqa Товар'ga (Модифицированный) o'tkaziladigan hujjat. Eski Товар qoldig'i kamayadi, yangisi oshadi.
_Avoid_: модификация, переоборудование, конверсия, almashtirish

**Списание**:
Sotuvsiz skladdan chiqarish hujjati. Zavod raqami bo'yicha chiqarilganda qurilma «Списан» holatiga o'tadi; raqamsiz tovar faqat miqdor bo'yicha, alohida tasdiq bilan chiqariladi. Mijozdan qaytgan nosoz qurilma sklad miqdoriga qayta qo'shilmagani uchun uning faqat holati o'zgaradi.
_Avoid_: расход (sotuvni ham bildiradi), outflow (matnda)

**Возврат**:
Ro'yxatda mavjud qurilmani mijozdan qaytarib olish hujjati; oldingi holati va sotuv hujjati mavjudligi qabul qilishni cheklamaydi. Yaroqli qurilma skladda mavjud, nosozi brak holatiga o'tadi.
_Avoid_: возврат товара, refund

### Mijoz statistikasi

**Продано устройств**:
Mijozning yakunlangan sotuvlaridagi hisoblagich va konsentrator tovarlari miqdori; zavod raqamisiz sotilganlari ham kiradi, modul va boshqa butlovchi tovarlar kirmaydi. Sotuv tarixini ifodalaydi: keyingi qaytarish yoki qurilmaning joriy holati uni kamaytirmaydi.
_Avoid_: mijozdagi qurilmalar, joriy sotilganlar, sotilgan tovarlar
