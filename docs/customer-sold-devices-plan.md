# Mijoz statistikasida «Продано устройств» va sotilgan qurilmalar modali

Holat: reja 2026-10-08 da Q1–Q12 savollari asosida kelishildi. Uchala bosqich amalga oshirildi, tegishli testlar va brauzer tekshiruvi bajarildi.

Bu hujjat chat kontekstisiz o'qiladi: kerakli qoidalar, fayllar va tekshiruvlar shu yerda. Atamalar [CONTEXT.md](../CONTEXT.md) bo'yicha ishlatiladi.

## Maqsad

Mijozni ko'rish sahifasidagi (`/trade/customers/{id}`) «Статистика» blokiga to'rtinchi ko'rsatkich qo'shiladi: mijozga nechta qurilma sotilgani. Son bosilganda modal ochiladi; unda shu mijozga sotilgan zavod raqamli qurilmalar ro'yxati ko'rinadi va ular bo'yicha qidirish mumkin.

## Kelishilgan talablar

| Savol | Qaror |
|---|---|
| Q1 | Ro'yxat sotuv tarixini ko'rsatadi: mijozning sotuvlariga bog'langan barcha qurilmalar, keyin qaytarilgan yoki skladga qaytganlari ham |
| Q2 | Son sotilgan miqdorni sanaydi, zavod raqamisiz sotilganlari ham kiradi |
| Q3 | Faqat yakunlangan sotuvlar; «Новый» va «В обработке» sotuvlar kirmaydi |
| Q4 | Bitta qidiruv maydoni (zavod raqami qisman, tovar nomi), «Товар» filtri, sotuv sanasi oralig'i, bir nechta zavod raqami bilan qidiruv |
| Q5 | Ustunlar: zavod raqami, tovar, sotuv sanasi, sotuv hujjatiga havola. Narx ustuni va Excel eksport yo'q |
| Q6 | Alohida ruxsat yo'q: mijoz sahifasini ko'rgan har kim ko'radi |
| Q7 | Miqdorga faqat qurilma tovarlari (hisoblagich, konsentrator) kiradi; modul, avtomat, TT kabi tovarlar kirmaydi. Bazaga yangi maydon qo'shilmaydi |
| Q8 | Modal tepasida bitta qator: jami / zavod raqamli / raqamsiz |
| Q9 | «Текущий статус» ustuni va boshqa mijozga sotilganlik belgisi bo'ladi |
| Q10 | Ko'p raqamli qidiruvda topilmagan raqamlar ro'yxati chiqadi, sababi ko'rsatilmaydi |
| Q11 | Belgi taxminsiz qo'yiladi (qoida quyida) |
| Q12 | `CONTEXT.md`dagi «Товар» ta'rifi tuzatildi: butlovchilar ham Товар |

Doiradan tashqari: narx ustuni, eksport, yangi ruxsat, migratsiya, `devices.active_order_id`ni eski qurilmalar uchun to'ldirish, «Всего заказов» kabi mavjud uchta ko'rsatkichni o'zgartirish.

## Hisoblash qoidalari

Uchala ko'rsatkich va jadval bitta umumiy ta'rifdan chiqadi. Qoida bir joyda (servisda) yoziladi, sahifa va modal uni qayta yozmaydi.

**Hisobga olinadigan sotuv qatori** — quyidagilarning barchasi bajarilgan `order_items` yozuvi:

- `orders.customer_id` = shu mijoz;
- `orders.deleted_at IS NULL` va `orders.status = OrderStatusesEnum::COMPLETED`;
- `order_items.deleted_at IS NULL`;
- `order_items.item_id` qurilma tovarlari ro'yxatida.

**Qurilma tovarlari ro'yxati** — `DeviceModelResolver::MODEL_MAP`dagi barcha identifikatorlar va `CONCENTRATOR_MODEL_ID`. Boshqa manba (kategoriya nomi, qurilmasi bor tovarlar) ishlatilmaydi: «KAIFA» kategoriyasida «GPRS Модуль KaiFa» va «Optical port KAIFA» kabi qurilma bo'lmagan tovarlar bor.

| Ko'rsatkich | Formula |
|---|---|
| Всего продано (statistikadagi son) | hisobga olinadigan qatorlar bo'yicha `SUM(order_items.amount)` |
| С заводским номером | shu qatorlarga tegishli `order_item_devices` yozuvlari soni |
| Без номера | Всего продано − С заводским номером |
| Jadval qatorlari | o'sha `order_item_devices` yozuvlari, har biri alohida qator |

Jadval qatori — bitta sotuvdagi bitta qurilma. Qurilma shu mijozga ikki marta sotilgan bo'lsa, ikki qator bo'ladi. Qaytarish (`DeviceReturn`) hech bir sonni kamaytirmaydi.

`OrderItem::order()` munosabati `withTrashed()` bilan e'lon qilingan, shuning uchun o'chirilgan sotuvlarni so'rovda aniq chiqarib tashlash kerak; `OrderItem`ning o'zi esa soft delete scope'iga ega.

### Tekshirish uchun namunaviy qiymatlar

2026-10-08 dagi lokal `sam_trade` bazasida 5-mijoz (Ako Sayfullo Buxoro, 70 ta yakunlangan sotuv):

| Ko'rsatkich | Qiymat |
|---|---:|
| Barcha tovarlar miqdori | 9 058 |
| Shundan «GPRS Модуль KaiFa» | 1 706 |
| Всего продано | 7 352 |
| С заводским номером | 2 144 |
| Без номера | 5 208 |
| Jadvaldagi qurilmalardan hozir «Продано» / «На складе» | 2 126 / 18 |

Shu bazada `devices.active_order_id` 10 830 ta «Продано» qurilmadan faqat 446 tasida to'ldirilgan (qolganlari uchun boshlang'ich tarix yozilmagan). Shu sababli ro'yxat `active_order_id`dan emas, `order_item_devices`dan quriladi; `active_order_id`ga tayangan so'rov bu mijozda 110 ta qaytaradi.

## Modal mazmuni

Sarlavha: «Проданные устройства». Yopish tugmasi «Закрыть», saqlash tugmasi yo'q.

Tepadagi qator: «Всего продано: 7 352 · с заводским номером: 2 144 · без номера: 5 208». Bu qator filtr va qidiruvga bog'liq emas.

### Ustunlar

| Ustun | Manba | Izoh |
|---|---|---|
| Заводской номер | `devices.factory_number` | nusxalash mumkin |
| Товар | sotuv qatoridagi tovar nomi (`order_items.item_id`) | qurilmaning joriy tovari emas |
| Дата продажи | `orders.date`, `d.m.Y` | saralash mumkin |
| Продажа | «№ {orders.id}» | `OrderResource::getUrl('view', ...)`, yangi oynada |
| Текущий статус | `devices.status`, `DeviceStatusEnum::label()` va `color()` | ostida belgi matni |

Standart tartib: sotuv sanasi kamayish bo'yicha, tenglikda sotuv raqami va yozuv identifikatori kamayish bo'yicha. Sahifalash Filament'ning standart rejimida (`PaginationMode::Default`): jami qatorlar soni ko'rinadi.

### Boshqa mijozga sotilganlik belgisi

Qator (qurilma D, mijoz C) uchun «boshqa sotuv» — D bog'langan, o'chirilmagan sotuvning o'chirilmagan qatori bo'lib, sotuvning mijozi C emas. Sotuv statusi ahamiyatsiz: yakunlanmagani ham hisoblanadi. Mijozi ko'rsatilmagan sotuv ham boshqa sotuv hisoblanadi va «Без клиента» deb nomlanadi.

Belgi quyidagi ikki shart birga bajarilganda chiqadi:

1. D uchun kamida bitta boshqa sotuv bor;
2. D ning joriy egasi (`devices.active_order_id`) C ning sotuvi emas.

Joriy ega yozilmagan (eski) qurilmada ikkinchi shart har doim bajariladi, shuning uchun belgi ikkala mijozda ham chiqadi. Egani sana bo'yicha taxmin qilish taqiqlanadi: bazadagi 32 ta shunday qurilmaning 30 tasida ikkala sotuv bir kunga to'g'ri keladi.

Matni: «Есть продажа другому клиенту: {mijoz nomlari, vergul bilan}». Status ostida kichik yozuv sifatida chiqadi.

| Holat | Belgi |
|---|---|
| A ga sotilgan, qaytarilgan, hozir «На складе» | yo'q |
| A ga sotilgan, qaytarilgan, B ga sotilgan (joriy ega B) | A da bor, B da yo'q |
| Eski yozuv: A va B sotuviga bog'langan, joriy ega yozilmagan | A da ham, B da ham bor |
| A ga sotilgan, hozir B ning yakunlanmagan sotuvida band | A da bor |

### Qidiruv va filtrlar

- **Qidiruv maydoni**: zavod raqami va sotuv qatoridagi tovar nomi bo'yicha, qisman va registrga bog'liq bo'lmagan moslik.
- **Товар**: shu mijozning jadvalida uchraydigan tovarlardan tanlash.
- **Дата продажи**: «dan» va «gacha» sanalari, ikkalasi ham ixtiyoriy va chegaralar kiradi.
- **Заводские номера**: ko'p qatorli matn maydoni. Qiymat bo'shliq, yangi qator, vergul va nuqtali vergul bo'yicha bo'linadi; bo'sh bo'laklar tashlanadi, takrorlar bittaga keltiriladi. Har bir raqam `factory_number`ga to'liq mos kelishi bilan qidiriladi.

«Заводские номера» filtri faol bo'lganda jadval tepasida chiqadi:

- «Найдено X из Y», bu yerda Y — kiritilgan turli raqamlar soni, X — ulardan jadvalning joriy natijasida (barcha sahifalar, boshqa faol filtrlar va qidiruv bilan birga) uchraydiganlari;
- X < Y bo'lsa, «Не найдено:» va topilmagan raqamlar kiritilgan tartibda. Sababi ko'rsatilmaydi.

## Texnik yechim

Migratsiya va yangi kutubxona kerak emas. Filament 4.15 ishlatiladi.

| Fayl | O'zgarish |
|---|---|
| `Modules/Trade/app/Services/DeviceModelResolver.php` | Qurilma tovarlari identifikatorlarini qaytaruvchi ochiq metod (`MODEL_MAP` + konsentrator, takrorsiz) |
| `Modules/Trade/app/Models/OrderItemDevice.php` (yangi) | `order_item_devices` jadvali ustidagi model: `orderItem()` va `device()` munosabatlari. Jadvalda `id` va vaqt ustunlari bor |
| `Modules/Trade/app/Services/CustomerSoldDevicesService.php` (yangi) | Yuqoridagi qoidalarning yagona joyi: jadval so'rovi, uch ko'rsatkich, belgi uchun boshqa mijozlar nomlari, zavod raqamlari matnini bo'lish |
| `Modules/Trade/app/Livewire/CustomerSoldDevicesTable.php` (yangi) | Filament jadvalli Livewire komponenti; `#[Locked] public int $customerId` |
| `Modules/Trade/resources/views/livewire/customer-sold-devices-table.blade.php` (yangi) | Tepadagi qator, «Найдено X из Y» bloki, jadval |
| `Modules/Trade/app/Filament/Resources/CustomerResource/Schemas/CustomerInfoList.php` | To'rtinchi ko'rsatkich va modalni ochuvchi action; grid 4 ustunli |

Tayanch nuqtalar:

- **Bosiladigan son**: infolist entry'ga `->action(Action)` berilsa, Filament butun entry'ni tugma qilib chizadi (`vendor/filament/infolists/src/Components/Entry.php`). Mavjud uchta ko'rsatkichning ko'rinishi (badge, `size('lg')`, ikonka) takrorlanadi; yorliq «Продано устройств».
- **Modal ichidagi jadval**: mavjud naqsh `Modules/Cash/app/Filament/Resources/CashboxesResource/Pages/ManageCashboxes.php`da — action `schema()`siga `Filament\Schemas\Components\Livewire::make(...)`, `modalSubmitAction(false)`, `formWrapper(false)`, `modalCancelActionLabel('Закрыть')`. Mijoz identifikatori komponentga `customerId` sifatida uzatiladi.
- **Komponent ro'yxatga olinishi**: `Modules/Trade/app/Livewire` papkasi modul plagini orqali avtomatik topiladi, qo'lda ro'yxatga olish kerak emas.
- **Jadval modeli**: qator kaliti `order_item_devices.id` bo'lishi shart. `Device` ustidan so'rov qurilsa, ikki marta sotilgan qurilma bir xil kalitli ikki qator beradi.
- **Sahifa manzili bilan to'qnashuv**: shu sahifada `DebtLedgerTable` jadvali ham bor. Yangi jadvalga `queryStringIdentifier` beriladi, toki sahifalash va qidiruv holati aralashmasin.
- **N+1**: belgi va ustunlar uchun kerakli munosabatlar (`device.activeOrder`, `device.orderItems.order.customer`, `orderItem.item`, `orderItem.order`) sahifadagi qatorlar uchun oldindan yuklanadi.
- **Statistikadagi son**: mavjud uchta ko'rsatkich kabi sahifa ochilganda bitta agregat so'rov bilan hisoblanadi; kesh kerak emas.

## Bosqichlar

Har bir bosqich testlari bilan alohida commit bo'ladi.

| Bosqich | Ish | Tugallanganlik mezoni |
|---|---|---|
| 1. Qoidalar | Resolver metodi, `OrderItemDevice` modeli, servis | Servis testlari o'tadi: uch ko'rsatkich, jadval so'rovi, belgi, raqamlarni bo'lish |
| 2. Jadval komponenti | Livewire komponent va view: ustunlar, tartib, qidiruv, uch filtr, «Найдено X из Y» | Komponent testlari o'tadi |
| 3. Sahifaga ulash | «Продано устройств» ko'rsatkichi va modal | Sahifa testi o'tadi; brauzerda 5-mijozda 7 352 va modalda 2 144 qator ko'rinadi |

## Test rejasi

Testlar Pest bilan `Modules/Trade/tests/Feature` ichida yoziladi (`RefreshDatabase` ulangan). Mavjud namunalar: `tests/Feature/ViewCustomerPaymentCategoryTest.php` (mijoz sahifasi, panel va ruxsatlar), `Modules/Trade/tests/Feature/DeviceReturnTest.php` (sotuv yaratish va qurilmani bog'lash).

Test ma'lumotlari uchun eslatmalar:

- Qurilma tovari resolver xaritasidagi identifikator bilan yaratiladi (masalan `id = 1` yoki `11`), aks holda u qurilma tovari hisoblanmaydi. Namuna: `DeviceModelResolverIntegrationTest.php`.
- `Order` va `OrderItem` kuzatuvchilari qarz, qoldiq va qurilma statusini hisoblaydi. Eski yozuvni (joriy egasi yo'q) imitatsiya qilish uchun `DeviceStatusServiceTest.php`dagi `updateQuietly` va `OrderItem::withoutEvents` usuli ishlatiladi.
- `Currency::UZS_ID` identifikatorli valyuta test boshida yaratiladi.

| Yo'nalish | Tekshiriladigan holatlar |
|---|---|
| Всего продано | Bir nechta sotuv va qator yig'indisi; zavod raqamisiz qator ham kiradi; qurilma bo'lmagan tovar kirmaydi; boshqa mijozning sotuvi kirmaydi |
| Sotuv holati | Yakunlanmagan sotuv, o'chirilgan sotuv va o'chirilgan sotuv qatori uchala ko'rsatkichga ham, jadvalga ham kirmaydi |
| Tarix | Qurilma sotilgandan keyin «На складе» holatiga o'tgan bo'lsa ham jadvalda qoladi va son kamaymaydi |
| Jadval | Faqat shu mijozning qatorlari; bir qurilmaning ikki sotuvi ikki qator; «Товар» sotuv qatoridagi tovarni ko'rsatadi; standart tartib |
| Belgi | Yuqoridagi to'rt holatning har biri; mijozi yo'q sotuv «Без клиента» deb chiqadi |
| Qidiruv | Zavod raqamining bir qismi; tovar nomi; mos kelmaydigan matn |
| Filtrlar | «Товар»; sana oralig'ining har ikki chegarasi; ikkalasi birga |
| Заводские номера | Turli ajratgichlar va takrorlar; hammasi topilgan; qisman topilgan va topilmaganlar tartibi; boshqa mijozga sotilgan raqam topilmagan deb chiqadi; boshqa filtr bilan birga X o'zgaradi |
| Sahifa | «Продано устройств» va to'g'ri son ko'rinadi; action modalni ochadi; sotuvi yo'q mijozda 0 |

Har bir bosqichda tegishli fayl `php artisan test --compact <fayl>` bilan, oxirida `tests/Feature/ViewCustomerPaymentCategoryTest.php` ham ishga tushiriladi. PHP o'zgarishlaridan keyin `vendor/bin/pint --dirty` bajariladi.

## Amalga oshirish holati

- 1-bosqich: resolver identifikatorlari, `OrderItemDevice` modeli va yagona hisoblash servisi tayyor. Servis testlari va `vendor/bin/pint --dirty` bajarildi. Testlar parallel ishlar bilan to'qnashmasligi uchun `DB_DATABASE=sam_trade_customer_devices_test` muhitida ishga tushiriladi.

- 2-bosqich: Livewire jadvali va view tayyor; ustunlar, tarixiy tartib, registrga bog'liq bo'lmagan qidiruv, uch filtr va barcha sahifalar bo'yicha topilgan raqamlar hisobi tekshirildi. `CustomerSoldDevicesTableTest.php`: 19 test (90 assertion) o'tdi; `vendor/bin/pint --dirty` bajarildi.

- 3-bosqich: mijoz sahifasidagi to'rtinchi ko'rsatkich va modal ulandi. `ViewCustomerSoldDevicesTest.php`: 3 test (40 assertion); mavjud `tests/Feature/ViewCustomerPaymentCategoryTest.php`: 11 test (74 assertion) o'tdi. `vendor/bin/pint --dirty` va `npm run build` muvaffaqiyatli bajarildi. Chrome'da 5-mijoz uchun 7 352 / 2 144 / 5 208, jami 2 144 jadval qatori, qisman qidiruv va ko'p raqamli filtr tekshirildi.
