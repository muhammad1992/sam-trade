# Qurilma va korobka bo'yicha qidiruv («Поиск устройства») — amalga oshirish rejasi

Holat: implementatsiya va brauzer tekshiruvi yakunlandi; yangi servislar va sahifaning 35 testi o'tdi (138 assertion). Fizik skaner va telefon kamerasi bilan sinov qoladi. Branch: `search-by-device-and-package-number`.

Maqsad: bitta qidiruv maydoniga Заводской номер yoki Коробка barcode'i kiritilganda (yoki skanlanganda) shu Устройство / Коробка haqida ma'lumot chiqsin: qachon keldi, kimga va qachon sotildi, Приход va Продажа'ni qaysi foydalanuvchi bajardi hamda to'liq История устройства. Sahifa faqat o'qiydi; hech qanday yozuvni o'zgartirmaydi.

Ko'rinish namunasi: foydalanuvchi yuborgan skrinshotdagi «Сведения об абоненте» sahifasi (bu branch'da yo'q) — tepada bitta maydon (ichida kamera tugmasi) va «Поиск» tugmasi, ostida kartalar.

Atamalar [CONTEXT.md](../CONTEXT.md) bo'yicha ishlatiladi: Устройство, Заводской номер, Коробка, Товар, Статус устройства, Приход, Продажа, Возврат, Замена модуля, Подтверждение наличия, История устройства.

## 0. Qarorlar

### 0.1 Foydalanuvchi talabi

- Qidiruv faqat ikki qiymat bo'yicha: Устройство'ning Заводской номер'i va Коробка raqami (barcode'i).
- Natijada: qachon keldi; kimga, qachon sotildi; Приход'ni va Продажа'ni qaysi foydalanuvchi qildi; boshqa ma'lumotlar.

### 0.2 Foydalanuvchi javoblari

- **Q4.** Sahifa uchun alohida ruxsat kerak emas. Sahifani Trade paneliga kirgan har bir foydalanuvchi ochadi; ruxsat tekshiruvi qo'yilmaydi.

### 0.3 Qabul qilingan qarorlar

Foydalanuvchining ushbu reja bo'yicha amalga oshirish topshirig'i bilan quyidagi tavsiyalar qabul qilindi.

| № | Savol | Qabul qilingan tavsiya | Alternativa |
|---|---|---|---|
| Q1 | Sahifa nomi va joyi | «Поиск устройства», Trade panelida guruhsiz, «Инфопанель»dan keyin (namunadagidek) | «Данные» guruhida «Устройства» yonida |
| Q2 | Aniq mos kelmasa nima bo'ladi | Kamida 5 belgi kiritilgan bo'lsa qisman qidiruv; 20 tagacha nomzod ro'yxati chiqadi, bittasi bosiladi | Faqat aniq moslik |
| Q3 | Narxlar (sotuv narxi, tannarx) | Ko'rsatilmaydi; hujjatga havola beriladi | Sotuv narxini ko'rsatish |
| Q5 | Mobil ilova | Bu bosqichda yo'q; servis qayta ishlatiladigan qilib yoziladi | Mobil API endpoint ham qo'shish |

### 0.4 Texnik qarorlar (Claude tavsiyasi)

- Yangi jadval, ustun yoki migratsiya **kerak emas**. Barcha ma'lumot mavjud jadvallardan o'qiladi.
- Sahifa — oddiy Filament `Page` (Livewire + Blade, Filament Blade komponentlari). Vue/Mingle kerak emas: sahifa faqat o'qiydi.
- Qidiruv va tarix mantig'i ikki alohida servisda: `DeviceLookupService` (nimani topdik) va `DeviceHistoryService` (История устройства qatorlari). Sahifada biznes mantiq bo'lmaydi.
- «Продажа» kartasi faqat **joriy** sotuvni ko'rsatadi (`devices.active_order_id`). Eski sotuvlar faqat tarix jadvalida turadi. Sabab: CONTEXT.md bo'yicha tarixdagi eski sotuv qurilmaning hozirgi bandligini bildirmaydi.
- Bekor qilingan amallar tarixdan yashirilmaydi: xira ko'rinishda, «Отменено» belgisi, kim va qachon bekor qilgani bilan chiqadi.
- Soft-delete qilingan hujjatga tegishli qator ham ko'rinadi, «документ удалён» belgisi bilan; havola berilmaydi.
- Qidirilgan qiymat URL'da saqlanadi (`?q=...`): sahifani yangilash natijani yo'qotmaydi, boshqa sahifalardan to'g'ridan-to'g'ri havola berish mumkin.
- Qurilma va korobka barcode'i bir xil bo'lsa, tanlangan tur URL'dagi `kind=device|package` orqali saqlanadi.
- Kiritish uzunligi sahifada 255 belgi bilan cheklanadi va serverda tekshiriladi.
- Konteyner raqami (`device_packages.container_number`) bo'yicha qidiruv yo'q: talabda faqat ikki qiymat bor.

### 0.5 Ma'lumot cheklovi (qaror emas, fakt)

`receipts` va `orders` jadvallarida muallif ustuni yo'q. Amalni kim bajargani faqat `device_status_operations.actor_id`da saqlanadi; bu jadval 2026-09-06 migratsiyasi bilan paydo bo'lgan. Shu sanadan oldingi Приход va Продажа uchun foydalanuvchi hech qayerda yozilmagan, shuning uchun sahifada «—» chiqadi. Sana, mijoz va hujjat esa eski yozuvlar uchun ham mavjud. Yangi amallar uchun `actor_id` to'ldirilmoqda, qo'shimcha ustun shart emas.

## 1. Koddan topilgan holat

- [Device](../Modules/Trade/app/Models/Device.php): `barcode` (majburiy, unique), `factory_number` (nullable, unique emas), `model_id` (Товар), `device_package_id`, `status` ([DeviceStatusEnum](../Modules/Trade/app/Enums/DeviceStatusEnum.php)), `active_order_id`, `current_status_operation_id`. Yangi yozuvlarda `factory_number === barcode` ([DeviceStatusService::register](../Modules/Trade/app/Services/DeviceStatusService.php)); eski yozuvlarda farq qilishi yoki bo'sh bo'lishi mumkin ([device-status-plan.md](device-status-plan.md), 56-qator).
- [DevicePackage](../Modules/Trade/app/Models/DevicePackage.php): `barcode` (unique, `C...`), `model_id`, `container_number`, `note`. Tarkib `devices.device_package_id` orqali; sotilgan qurilmalar ham korobkaga bog'langan holda qoladi ([device-status-plan.md](device-status-plan.md), 58-qator).
- [DeviceStatusOperation](../Modules/Trade/app/Models/DeviceStatusOperation.php): `device_id`, `operation_type`, `source` (morph), `actor_id`, `before_state`, `after_state`, `cancelled_at`, `cancelled_by`, `cancellation_reason`. `actor_id` uchun relation hali yo'q.
  - `operation_type` qiymatlari: `legacy_baseline`, `receipt`, `confirmation`, `reservation`, `sale`, `release`, `return`, `adjustment`, `placement`.
  - Holat nusxasi kalitlari: `status`, `active_order_id`, `device_package_id`, `model_id`, `availability_source_type`, `availability_source_id`.
  - `placement` manbalari: `ModuleReplacement` (Замена модуля), `Device` (qo'lda korobka/tovar o'zgarishi), `DevicePackage` (import), Repair `Device`.
- Hujjat bog'lanishlari (pivotlar) yangi oqimda ham yoziladi, ya'ni yangi amal uchun ham pivot, ham `device_status_operations` qatori bo'ladi:
  - `receipt_devices` → [Receipt](../Modules/Inventory/app/Models/Receipt.php) (`date`, `warehouse_id`; soft delete).
  - `order_item_devices` → [OrderItem](../Modules/Trade/app/Models/OrderItem.php) → [Order](../Modules/Trade/app/Models/Order.php) (`date`, `customer_id`, `status`; ikkalasi soft delete). `Device::orderItems()` o'chirilgan qatorlarni ko'rsatmaydi.
  - `device_return_devices` → [DeviceReturn](../Modules/Trade/app/Models/DeviceReturn.php) (`date`, `returner_name`, `is_resellable`; soft delete).
  - `module_replacement_devices` → [ModuleReplacement](../Modules/Trade/app/Models/ModuleReplacement.php) (`date`, `created_by`; soft delete). `created_by` uchun relation hali yo'q.
  - [StockConfirmation](../Modules/Trade/app/Models/StockConfirmation.php): `created_by`, `confirmed_at`, `device_package_id`. Filament resursi yo'q.
- Mavjud ko'rinish: [DeviceResource](../Modules/Trade/app/Filament/Resources/DeviceResource/DeviceResource.php) infolist'i oxirgi Приход, joriy Продажа va Замена модуля'ni ko'rsatadi, lekin foydalanuvchini va to'liq tarixni ko'rsatmaydi. U o'zgartirilmaydi.
- Hujjat sahifalari: `ReceiptResource` → `batch-edit`; `OrderResource` → `view`; `DeviceReturnResource` → `view`; `ModuleReplacementResource` → `view`; `DevicePackageResource` → `view`.
- Modul sahifalari avtomatik topiladi: `Modules/Trade/app/Filament/Pages` katalogi `TradePlugin` orqali Trade paneliga ulanadi (katalog hali yo'q). Namuna: [Cash](../Modules/Cash/app/Filament/Pages/Cash.php).
- Skaner ([barcode-scan-assets](../Modules/Trade/resources/views/filament/barcode-scan-assets.blade.php), Trade panelining har sahifasida yuklanadi):
  - `public/js/sam-hardware-scanner.js`: apparat skaner qiymatini `[data-barcode-scan-target]` belgili maydonga yozadi, `input` va Enter `keydown` hodisalarini yuboradi. Belgili maydon bo'lmasa global qidiruvga yuboradi.
  - `public/js/sam-barcode-scanner.js`: kamera. Namuna: [DeviceReturnForm](../Modules/Trade/app/Filament/Resources/DeviceReturnResource/Schemas/DeviceReturnForm.php), 119–131-qatorlar — `window.SamBarcodeScanner.open(function (c) { window.SamScan.deliver(c); })`.
- Shield ([config/filament-shield.php](../config/filament-shield.php)): `discovery.discover_all_pages = true`, shuning uchun har bir sahifaga `View:{ClassName}` ruxsati generatsiya qilinadi va rollar interfeysida ko'rinadi. Bu ruxsatni faqat `HasPageShield` trait'ini ishlatgan sahifa tekshiradi; loyihadagi sahifalar (masalan `Cash`) uni ishlatmaydi. `pages.exclude` ro'yxatidagi sahifalarga ruxsat generatsiya qilinmaydi.
- Testlar PostgreSQL'da ishlaydi (`phpunit.xml`), shuning uchun `ilike` ishlatish mumkin. Uslub namunasi: [DeviceReturnTest](../Modules/Trade/tests/Feature/DeviceReturnTest.php), [CashPageCategoryFilterTest](../tests/Feature/CashPageCategoryFilterTest.php) (`Filament::setCurrentPanel(...)`, `Permission::findOrCreate(...)`).

## 2. Qidiruv qoidalari

Kirish: bitta satr. Avval `trim` qilinadi; bo'sh bo'lsa qidiruv bajarilmaydi.

1. **Aniq moslik.** Qiymat o'zi va katta harfga o'tkazilgan ko'rinishi bilan solishtiriladi (`c13a...` ham topilsin):
   - Коробка: `device_packages.barcode`.
   - Устройство: `devices.barcode` yoki `devices.factory_number`.
2. Aniq moslik bitta bo'lsa — shu Устройство yoki Коробка natijasi chiqadi.
3. Aniq moslik bir nechta bo'lsa (`factory_number` unique emas) — nomzodlar ro'yxati.
4. Aniq moslik yo'q va uzunlik ≥ 5 bo'lsa — qisman qidiruv (`ilike %qiymat%`, `%` va `_` ekranlanadi) ikkala jadvalda. Har biridan ko'pi bilan 20 ta. Bitta topilsa — to'g'ridan-to'g'ri natija; ko'p bo'lsa — nomzodlar ro'yxati. Chegara to'lsa «уточните запрос» yozuvi chiqadi.
5. Hech narsa topilmasa — «Ничего не найдено». Qiymat zavod barcode'i formatiga mos kelsa ([DeviceModelResolver::detectModelId](../Modules/Trade/app/Services/DeviceModelResolver.php)), qo'shimcha: «По штрихкоду это {Товар}, но устройство не зарегистрировано».

Qidiruv turini `C` prefiksiga qarab ajratish **yo'q**: ikkala jadval ham tekshiriladi. Sabab: eski qurilmalarning barcode'i formatga mos kelmasligi mumkin.

`DeviceLookupService::search()` natijasi:

```php
/**
 * @return array{
 *     type: 'device'|'package'|'candidates'|'not_found',
 *     device?: Device,
 *     package?: DevicePackage,
 *     devices?: Collection<int, Device>,
 *     packages?: Collection<int, DevicePackage>,
 *     limit_reached?: bool,
 *     detected_good?: ?Good,
 * }
 */
public function search(string $term): array
```

## 3. Natija ekranlari

Interfeys matni rus tilida (loyiha odati).

### 3.1 Устройство topilganda

**«Устройство» kartasi:** Заводской номер; Штрих-код (faqat zavod raqamidan farq qilsa); Товар; Статус (rangli belgi); Коробка (bosilsa shu korobka qidiriladi) yoki «Без коробки»; Контейнер.

**«Приход» kartasi** (ma'lumot bo'lmasa karta ko'rinmaydi): Дата прихода (`receipts.date`); Склад; Принял (foydalanuvchi) va amal vaqti; «Открыть приход».
Manba: bekor qilinmagan oxirgi `receipt` amali. U bo'lmasa — amal qatori bo'lmagan eski `receipt_devices` bog'lanishlari bo'yicha sanasi eng keyingi Приход (foydalanuvchi «—»). Bekor qilingan amal pivot orqali qayta faol приход sifatida ko'rsatilmaydi; korobka jadvalidagi sana ham shu qoida bilan filtrlanadi.

**«Продажа» kartasi** (faqat `active_order_id` bo'lsa): Клиент; Дата продажи (`orders.date`); holat — «Зарезервирован» yoki «Продано» (Статус устройства'dan); Продал (foydalanuvchi) va amal vaqti; «Открыть заказ».
Foydalanuvchi manbasi: shu buyurtmaning bekor qilinmagan oxirgi `sale` amali; u bo'lmasa `reservation` amali.

**«История устройства» jadvali** (eng yangisi tepada): Дата и время · Действие · Документ / детали · Статус (oldingi → yangi) · Пользователь. Qatorlar 4-bo'lim bo'yicha yig'iladi.

### 3.2 Коробка topilganda

**«Коробка» kartasi:** Штрих-код; Товар; Контейнер; Примечание; Устройств — haqiqiy son / kutilgan son (`goods.units_per_package`, bo'lsa); status bo'yicha sanoq belgilari (masalan «На складе 4 · Продано 2»); «Открыть коробку».

**Устройства jadvali** (`devices.device_package_id` bo'yicha joriy bog'langanlar): Заводской номер · Товар · Статус · Дата прихода · Клиент · Дата продажи. Qator bosilsa shu Устройство natijasi ochiladi.

Jadval N+1 so'rovsiz yig'iladi (`model`, `activeOrder.customer`, `receipts` eager load). Korobkada ilgari bo'lib, keyin chiqarilgan qurilmalar ko'rsatilmaydi (9-bo'lim).

### 3.3 Nomzodlar ro'yxati

Ikki ro'yxat: Устройства (Заводской номер, Товар, Статус, Коробка) va Коробки (Штрих-код, Товар, qurilmalar soni). Qator bosilsa aniq qidiruv bajariladi.

### 3.4 Hujjat havolalari

Havola faqat joriy foydalanuvchi hujjat ro'yxatini va yozuvni ko'ra olsa chiqadi (`canViewAny()` va `canView($record)`); aks holda oddiy matn. Приход havolasi tahrirlash sahifasiga olib borgani uchun `canEdit($receipt)` ham talab qilinadi. Mijoz nomi, sanalar va foydalanuvchi ismlari Trade paneliga kirgan har bir foydalanuvchiga ko'rinadi (Q4).

## 4. История устройства qatorlari

`DeviceHistoryService::timeline(Device $device)` ikki manbani birlashtiradi.

### 4.1 Amallar (`device_status_operations`)

Qurilmaning barcha amallari, bekor qilinganlari ham. Vaqt — `created_at`. Foydalanuvchi — `actor_id`. Status — `before_state.status` → `after_state.status`.

| `operation_type` | Действие | Детали | Havola |
|---|---|---|---|
| `receipt` | Приход | Склад | `ReceiptResource` `batch-edit` |
| `confirmation` | Подтверждение наличия | Коробка barcode'i (bo'lsa) | — |
| `reservation` | Резерв | Клиент | `OrderResource` `view` |
| `sale` | Продажа | Клиент | `OrderResource` `view` |
| `release` | Снятие с продажи | Клиент | `OrderResource` `view` |
| `return` | Возврат | `returner_name`, годен / брак | `DeviceReturnResource` `view` |
| `adjustment` | Ручное изменение статуса | — | — |
| `placement`, manba `ModuleReplacement` | Замена модуля | eski Товар → yangi Товар (`model_id`) | `ModuleReplacementResource` `view` |
| `placement`, boshqa manba | Изменение коробки / товара | o'zgargan maydon: eski → yangi | — |
| `legacy_baseline` | Начальное состояние (перенос истории) | — | — |

Bekor qilingan amal: «Отменено» belgisi, `cancelled_at`, `cancelled_by` foydalanuvchisi, `cancellation_reason`.

### 4.2 Eski hujjat bog'lanishlari

Pivot orqali bog'langan, lekin shu qurilma uchun birorta amal qatori **bo'lmagan** hujjatlar (amal jadvali paydo bo'lishidan oldingi tarix). Takrorlanmaslik qoidasi: amallar orasida shu hujjat (`source_type` + `source_id`) uchraydigan bo'lsa, pivot qatori qo'shilmaydi. Buyurtma uchun solishtirish `order_id` bo'yicha (amal manbasi `Order`, pivot esa `OrderItem` orqali).

| Pivot | Действие | Детали | Пользователь |
|---|---|---|---|
| `receipt_devices` | Приход | Склад | — |
| `order_item_devices` | Продажа (buyurtma «Завершен») yoki Резерв | Клиент | — |
| `device_return_devices` | Возврат | `returner_name`, годен / брак | — |
| `module_replacement_devices` | Замена модуля | eski Товар → yangi Товар | `created_by` |

O'chirilgan hujjatlar ham olinadi (`withTrashed`). Vaqt — pivot `created_at`; u bo'sh bo'lsa hujjat sanasi. Bu qatorlarda status o'tishi ko'rsatilmaydi (ma'lumot yo'q) va «до ввода истории» belgisi turadi.

### 4.3 Qator shakli

```php
/**
 * @return Collection<int, array{
 *     at: CarbonInterface,
 *     type: string,
 *     label: string,
 *     details: ?string,
 *     document_date: ?CarbonInterface,
 *     status_from: ?DeviceStatusEnum,
 *     status_to: ?DeviceStatusEnum,
 *     actor_name: ?string,
 *     source: ?Model,
 *     source_deleted: bool,
 *     is_legacy: bool,
 *     cancelled_at: ?CarbonInterface,
 *     cancelled_by_name: ?string,
 *     cancellation_reason: ?string,
 * }>
 */
public function timeline(Device $device): Collection
```

Tartib: `at` kamayish bo'yicha; teng bo'lsa amal `id` kamayish bo'yicha. Havola (`url`) servisda emas, sahifada hisoblanadi — huquq tekshiruvi shu yerda.

## 5. Kod tuzilmasi

Yangi fayllar:

- `Modules/Trade/app/Services/DeviceLookupService.php` — 2-bo'lim.
- `Modules/Trade/app/Services/DeviceHistoryService.php` — 4-bo'lim; shuningdek 3.1 kartalari uchun `latestReceipt(Device)` va `currentSale(Device)` (hujjat + foydalanuvchi + amal vaqti).
- `Modules/Trade/app/Filament/Pages/DeviceLookup.php`
- `Modules/Trade/resources/views/filament/pages/device-lookup.blade.php`
- Testlar (7-bo'lim).

O'zgaradigan fayllar:

- [DeviceStatusOperation](../Modules/Trade/app/Models/DeviceStatusOperation.php): `actor(): BelongsTo` va `cancelledBy(): BelongsTo` (User).
- [ModuleReplacement](../Modules/Trade/app/Models/ModuleReplacement.php): `creator(): BelongsTo` (User).
- [config/filament-shield.php](../config/filament-shield.php): `pages.exclude`ga `DeviceLookup::class` (6-bo'lim).

Sahifa konturi:

```php
class DeviceLookup extends Page
{
    protected string $view = 'trade::filament.pages.device-lookup';

    protected static ?string $slug = 'device-lookup';

    protected static ?string $title = 'Поиск устройства';

    public string $query = '';

    #[Url(as: 'q')]
    public string $searched = '';

    public function mount(): void;               // $query = $searched

    public function search(): void;              // $searched = trim($query)

    public function open(string $term): void;    // nomzod / korobka qatori bosilganda

    #[Computed]
    public function result(): ?array;            // $searched bo'sh bo'lsa null
}
```

Modellar public xususiyatda saqlanmaydi: natija har safar `$searched`dan qayta hisoblanadi.

Qidiruv maydoni:

- `wire:model="query"`, `wire:keydown.enter="search"`, `autofocus`, `data-barcode-scan-target="true"` — apparat skaner qiymatni shu maydonga yozib, Enter yuboradi.
- Maydon ichida kamera tugmasi (`heroicon-o-qr-code`) — `DeviceReturnForm`dagi chaqiruv bilan bir xil.
- Yonida «Поиск» tugmasi (`wire:click="search"`, yuklanish holati bilan).

Ko'rinish Filament Blade komponentlarida (`x-filament-panels::page`, `x-filament::section`, `x-filament::badge`, `x-filament::button`, `x-filament::link`); qorong'i rejimni ham qo'llaydi. Status ranglari va yorliqlari `DeviceStatusEnum::color()` / `label()`dan olinadi.

## 6. Huquqlar

- Alohida ruxsat yo'q (Q4): sahifa `HasPageShield` ishlatmaydi, `canAccess()` va `shouldRegisterNavigation()` qayta yozilmaydi. Trade paneliga kirgan har bir foydalanuvchi uni menyuda ko'radi va ochadi.
- `DeviceLookup::class` `config/filament-shield.php`dagi `pages.exclude` ro'yxatiga qo'shiladi. Aks holda rollar interfeysida hech narsani boshqarmaydigan `View:DeviceLookup` katakchasi paydo bo'ladi.
- `shield:generate` ishga tushirish shart emas.
- Hujjat havolalari 3.4 bo'yicha: sahifa hammaga ochiq bo'lgani uchun bu tekshiruv majburiy.

## 7. Bosqichlar va testlar

Har bosqich alohida commit; har birida testlar o'tadi va `vendor/bin/pint --dirty` ishlatiladi. Testlar Pest'da, modellar factory orqali.

**1-bosqich — relationlar va `DeviceHistoryService`.** `Modules/Trade/tests/Feature/DeviceHistoryServiceTest.php`:

- Yangi oqim: Приход → Резерв → Продажа → Возврат; har qatorda to'g'ri yorliq, foydalanuvchi, status o'tishi, manba hujjat.
- Pivot ham, amal ham bor hujjat tarixda **bir marta** chiqadi.
- Eski qurilma (faqat pivot bog'lanishlari): Приход va Продажа qatorlari bor, foydalanuvchi `null`, `is_legacy = true`.
- Bekor qilingan amal `cancelled_at` va bekor qilgan foydalanuvchi bilan qaytadi.
- Soft-delete qilingan buyurtma qatori qoladi, `source_deleted = true`.
- Замена модуля qatorida eski → yangi Товар.
- `latestReceipt` / `currentSale`: yangi oqimda foydalanuvchi bilan, eski yozuvda foydalanuvchisiz; `active_order_id` bo'lmasa `currentSale` `null` (eski sotuv bog'lanishi bo'lsa ham).

**2-bosqich — `DeviceLookupService`.** `Modules/Trade/tests/Feature/DeviceLookupServiceTest.php`:

- `barcode` bo'yicha aniq; `barcode`dan farqli `factory_number` bo'yicha aniq; Коробка barcode'i bo'yicha aniq.
- Bo'shliq va kichik harf (`' c13a... '`) bilan ham topiladi.
- Bir xil `factory_number`li ikki qurilma → `candidates`.
- Qisman: 5+ belgi → nomzodlar; bitta moslik → to'g'ridan-to'g'ri natija; 4 belgi → `not_found`; `%` va `_` oddiy belgi sifatida ishlaydi.
- 20 tadan ko'p moslik → `limit_reached = true`.
- Topilmadi: formatga mos barcode uchun `detected_good` to'ldiriladi, mos bo'lmagani uchun `null`.

**3-bosqich — sahifa.** `Modules/Trade/tests/Feature/DeviceLookupPageTest.php` (`Filament::setCurrentPanel('trade')`):

- Hech qanday Shield ruxsati yo'q foydalanuvchi sahifani ochadi va qidiruv natijasini ko'radi.
- `?q=` bilan ochilganda natija darhol chiqadi.
- Qurilma qidirilganda mijoz nomi, Приход sanasi va foydalanuvchi ismlari ko'rinadi.
- Korobka qidirilganda qurilmalari va status sanoqlari ko'rinadi; qator bosilganda (`open`) qurilma natijasi chiqadi.
- `ViewAny:Order` / `View:Order` bo'lmagan foydalanuvchiga buyurtma havolasi chiqmaydi, mijoz nomi chiqadi.
- Topilmadi va nomzodlar holatlari.

**4-bosqich — yakun.** Brauzerda qo'lda tekshiruv: apparat skaner (maydon fokusda va fokussiz), telefon kamerasi, qorong'i rejim, tor ekran; rollar interfeysida `View:DeviceLookup` katakchasi yo'qligi.

### 7.1 Amalga oshirilgan qo'shimcha tekshiruvlar

- Korobka tarkibidagi ma'lumotni o'qish qo'shimcha qator so'rovlarini bajarmaydi; bekor qilingan приход sanasi ko'rsatilmaydi.
- Bir xil barcode'li qurilma va korobka orasidan tanlash va `kind` orqali qayta ochish tekshirildi.
- Qidiruv qurilma, amal va hujjat pivotlarini o'zgartirmasligi tekshirildi.
- Kamera va apparat skanerining mavjud integratsiyasi sahifa markup'ida tekshirildi.
- Apostrofli eski barcode'lar uchun tugma JavaScript qiymatlari to'g'ri ekranlanishi regressiya testi bilan tekshirildi.

### 7.2 Yakuniy tekshiruv natijalari

- `DeviceHistoryServiceTest`, `DeviceLookupServiceTest`, `DeviceLookupPageTest`: **35 test, 138 assertion o'tdi**.
- Mavjud `DeviceStatusServiceTest` va `ModuleReplacementTest` regressiya testlari ham o'tdi.
- Umumiy test bazasi parallel ishlarga xizmat qilgani uchun testlar alohida vaqtinchalik PostgreSQL bazasida bajarildi; ilovaning DB konfiguratsiyasi o'zgartirilmadi.
- `vendor/bin/pint --dirty`, yangi servislar va sahifaning PHP sintaksis tekshiruvi, `npm run build` va `git diff --check` muvaffaqiyatli yakunlandi.
- Haqiqiy Trade ma'lumotlari bilan brauzerda qurilma kartalari va tarixi, korobka tarkibi, qisman qidiruvdan nomzod tanlash, qurilma–korobka o'tishlari va URL orqali qayta ochish ishladi.
- Fokusdagi va fokussiz maydonga apparat skaneriga o'xshash tez klaviatura kiritishi yuborildi: qidiruv avtomatik bajarildi.
- Qorong'i rejim va 390 px tor ekran tekshirildi; sahifa bo'ylab gorizontal overflow kuzatilmadi. Tekshiruvdan keyin tema va viewport tiklandi.
- Rollarning «Страницы» bo'limida «Поиск устройства» / `View:DeviceLookup` katakchasi yo'q; rol ruxsatlari o'zgartirilmadi.
- Telefon kamerasi va haqiqiy apparat skaneri bu muhitda mavjud emas. Ular bilan fizik sinov bajarilmadi; mavjud umumiy skaner integratsiyasi ulandi va avtomatik test bilan qoplandi.

## 8. Qabul ssenariylari

1. Skladchi sahifani ochadi, qurilmani skanlaydi — kartalar va tarix chiqadi, hech narsa bosmasdan.
2. Sotilgan qurilma: kimga, qachon sotilgani va sotgan foydalanuvchi ko'rinadi; «Открыть заказ» buyurtmani ochadi.
3. Sotilib, qaytarilib, qayta sotilgan qurilma: «Продажа» kartasida faqat joriy sotuv, tarixda uchala amal.
4. 2026-09-06 dan oldin kelgan qurilma: sana va mijoz bor, foydalanuvchi «—».
5. Korobka skanlanadi: ichidagi qurilmalar, qaysi biri kimga sotilgani ko'rinadi.
6. Raqamning oxirgi 6 xonasi kiritiladi: nomzodlar ro'yxatidan tanlanadi.
7. Ro'yxatda yo'q raqam: «Ничего не найдено» va (formatga mos bo'lsa) Товар nomi.

## 9. Doiradan tashqari

- Mobil API endpoint (Q5).
- Narxlar va moliyaviy ma'lumot (Q3).
- Konteyner raqami bo'yicha qidiruv.
- Korobkada ilgari bo'lgan, keyin chiqarilgan qurilmalar va korobka darajasidagi tarix.
- `DeviceResource` infolist'ini yangi sahifaga almashtirish yoki «Устройства» / «Коробки» jadvallaridan shu sahifaga havola qo'shish.
- `receipts` / `orders`ga muallif ustuni qo'shish va eski yozuvlar uchun foydalanuvchini tiklash.
