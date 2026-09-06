# Замена модуля (ModuleReplacement) — amalga oshirish rejasi

> Grilling sessiyasi (2026-09-06) natijasi. Atamalar `CONTEXT.md` da, qoldiq mexanizmi qarori `docs/adr/0001-module-replacement-as-stock-movement.md` da. Bu hujjat **nima qilinishi** va **qanday tartibda** qilinishini belgilaydi.

---

## 0. Kelishilgan qarorlar (qisqa)

| # | Qaror |
|---|---|
| Xarita | Har `{faza}_{modul}` kalit → `[Стандарт, Модифицированный]`. `detectModelId()` doim Стандарт'ni qaytaradi (Приход, import, noma'lum skan). Almashtirishda kalit = barcode fazasi + **yangi modul**, natija = Модифицированный (`[1] ?? [0]`). |
| Приход | Faqat Стандарт. Zavoddan Модифицированный kelsa operator qatorda tovarni qo'lda almashtiradi (mavjud imkoniyat). Avtomatik taxmin yo'q. |
| Atama | Hujjat **«Замена модуля»** (`ModuleReplacement`); tovar turlari **Стандарт** / **Модифицированный**; modul **PLC / RF / GPRS**. |
| Kim o'tadi | Faqat `InStock`. `Pending`, `Reserved`, `Sold`, `Defective`, `Returned` rad etiladi. |
| Коробка | Faqat **butun korobka**: korobkadagi barcha `InStock` donalar bitta hujjatda o'tadi, `package.model_id` yangilanadi. Sotilganlar korobkaga bog'langan holda eski Товар bilan tarixda qoladi. Korobkada `Reserved` dona bo'lsa rad. Qisman o'tkazish yo'q. Korobkadagi dona alohida skanlansa butun korobka qo'shiladi. |
| Yangi modul | Hujjat uchun bitta. 1-fazali va 3-fazali korobkalar aralash bo'lishi mumkin, har biri o'z fazasi bo'yicha o'tadi. |
| Qoldiq | Alohida `module_replacements` + `module_replacement_devices`; `CalculateWarehouseBalanceFromDate` ga ikki oyoq (eski Товар minus, yangi plyus). Hujjatda `warehouse_id` (default «Склад», id 1). Sana qurilmaning oxirgi Приход sanasidan kichik bo'lmasin. |
| O'chirish | Soft-delete → qurilma va korobka `from_model_id` ga qaytadi, qoldiq qayta hisoblanadi. Himoya: qurilma hali `InStock` va joriy modeli `to_model_id` ga teng bo'lsagina. Tahrirlash v1 da yo'q (o'chirib qayta yaratiladi). |
| Hajm | Faqat skanlangan dona/korobka. Barcode'siz miqdor qatorlari yo'q. Modul ehtiyot qism sifatida hisobga olinmaydi. `note` bor. |
| Qayerda | Yaratish **mobil API** orqali (hozir API rejalashtiriladi va yoziladi). Web: Filament resurs faqat ro'yxat + ko'rish + o'chirish. Qurilma kartasida «Замена модуля» tarixi. |
| Mobil kontrakt | Alohida endpoint'lar: `POST /module-replacement/scan` va `POST /module-replacement`. Mavjud `/scan` o'zgarmaydi. |
| Sotuvda | Server qurilmani **haqiqiy** Товар'i bo'yicha qayta guruhlaydi (mobil va web). Web buyurtma saqlashda `devices.model_id` qayta yozilmaydi. Ko'chirilgan qator narxi = katalog `goods.price` (buyurtma valyutasiga konvertatsiya), operatorga xabar. |
| Admin | `DeviceResource` da «Товар» faqat `Pending` qurilmada tahrirlanadi. `DevicePackageApp` mavjud qurilma tovariga tegmaydi, tovari boshqa qurilmani rad etadi. |

---

## 1. Xarita refaktori (`Modules/Trade/app/Services/DeviceModelResolver.php`)

Hozirgi working tree'da takror kalitlar bor: PHP oxirgisini oladi, natijada Приход `3_0 → 46`, `4_8 → 43`, `1_0 → 41` (Модифицированный) qaytaryapti. Bu xato shu refaktor bilan yopiladi.

```php
// Modules/Trade/app/Enums/ModuleTypeEnum.php
enum ModuleTypeEnum: string
{
    case PLC = '0';
    case RF = '8';
    case GPRS = '9';
    // label(): 'PLC' | 'RF' | 'GPRS'; fromName('PLC') helper
}
```

```php
// DeviceModelResolver.php
/** @var array<string, list<int>> "{faza}_{modul}" => [Стандарт, Модифицированный?] */
private const MODEL_MAP = [
    '1_0' => [1, 41],  // MA110P (12/кор.)      | MA110U-PLC (10/кор.)
    '1_8' => [42],     // MA110U-RF
    '1_9' => [36],     // MA110U-GPRS
    '3_0' => [11, 46], // MA309P 80A (6/кор.)   | MA309P-PLC (5/кор.)
    '3_8' => [45],     // MA309P-RF
    '3_9' => [44],     // MA309P-GPRS
    '4_0' => [39],     // MA310U-PLC
    '4_8' => [20, 43], // MA310U (6/кор.)       | MA310U-RF (5/кор.)
    '4_9' => [40],     // MA310U-GPRS
];
private const CONCENTRATOR_MODEL_ID = 2; // barcode[2] === '9'

public static function detectModelId(string $barcode): ?int;                 // Стандарт: MAP[key][0]
public static function detectPhase(string $barcode): ?string;                // barcode[2]
public static function resolveModifiedModelId(string $barcode, ModuleTypeEnum $module): ?int; // MAP["{phase}_{module}"][1] ?? [0]
public static function moduleOfModel(int $modelId): ?ModuleTypeEnum;         // teskari xarita: 41 -> PLC, 36 -> GPRS
```

Muhim nuqta: «bir xil modul» tekshiruvi **barcode moduliga emas, joriy `model_id` moduliga** qaraydi (`moduleOfModel`). Masalan 36 → PLC → 41 dan keyin yana RF → `1_8` → 42 bo'lishi mumkin; 41 → PLC esa `same_module`.

Testlar (`Modules/Trade/tests/Unit/DeviceModelMapTest.php`): Стандарт har kalit uchun; Модифицированный `1_0/3_0/4_8` uchun; yagona kalitda ikkalasi bir xil; AJ-102; noto'g'ri prefix/qisqa barcode → null; `moduleOfModel` teskari xaritasi.

Mavjud chaqiruvlar (`BatchReceiptApp`, `ReceiptService`, `OrderBarcodeApp`, `ScanService`, `DevicePackageImport`) o'zgarmaydi: ular Стандарт'ni kutadi.

---

## 2. Ma'lumotlar modeli (Trade moduli)

```
module_replacements
  id, date (date), warehouse_id FK warehouses, new_module (char(1): '0'|'8'|'9'),
  note (text null), created_by FK users null, timestamps, deleted_at

module_replacement_devices
  id, module_replacement_id FK cascade, device_id FK devices,
  from_model_id FK goods, to_model_id FK goods,
  device_package_id FK device_packages null (o'sha paytdagi korobka, revert uchun),
  timestamps, unique(module_replacement_id, device_id)
```

Modellar: `ModuleReplacement` (SoftDeletes, `#[ObservedBy(ModuleReplacementObserver)]`, `devices(): HasMany ModuleReplacementDevice`, `warehouse()`, `new_module` cast → `ModuleTypeEnum`), `ModuleReplacementDevice` (`device()`, `fromModel()`, `toModel()`, `package()`).

`Device` ga: `moduleReplacements(): HasMany ModuleReplacementDevice` (tarix uchun).

---

## 3. Servis va qoidalar (`Modules/Trade/app/Services/ModuleReplacementService.php`)

### 3.1 `preview(string $barcode, ModuleTypeEnum $module): array` — skan uchun
- `C...` → korobka; `02...` → qurilma; qurilma korobkada bo'lsa **korobka sifatida** qaytadi (`expanded_from`).
- Korobka: `devices` (barcode, status), `in_stock`, `sold`, `reserved` sonlari, `from_item`, `to_item` (fazadan), `can_replace`, `reason`.
- Sabablar: `not_found`, `not_in_stock`, `reserved` (dona), `package_reserved` (korobka ichida band dona), `same_module`, `unknown_model` (joriy Товар xaritada yo'q, masalan AJ-102), `no_target` (kalit yo'q).

### 3.2 `create(array $data): ModuleReplacement` — saqlash (bitta tranzaksiya, `lockForUpdate`)
Kirish: `date?`, `warehouse_id`, `new_module`, `note?`, `rows: [{package_barcode?, barcodes[]}]`.
1. Barcode'larni yig'ish, qurilmalarni qulflab yuklash.
2. Har qurilma: mavjud, `InStock`, `moduleOfModel(model_id) !== new_module`, `resolveModifiedModelId` topildi, `date >= latestReceipt.date` (`before_receipt`).
3. **Butun korobka**: tegilgan har korobka uchun `InStock` donalar to'plami ⊆ yuborilganlar (aks holda `partial_package`); korobkada `Reserved` bo'lsa `package_reserved`.
4. Xato bo'lsa `ModuleReplacementConflictException` (Trade; `conflicts: [{barcode, reason}]`). Mobil `render()` → 422 `{success:false, message, code:'REPLACEMENT_CONFLICT', conflicts}` (`StockConflictException` bilan bir xil shakl).
5. Yozish: hujjat + qatorlar (`from_model_id`, `to_model_id`, `device_package_id`); `devices.model_id = to`; korobkalar `model_id = to`.
6. `CalculateWarehouseBalanceFromDate::run($date)`.
7. Qurilma statusi o'zgarmaydi (`InStock` qoladi); `RecalculateDeviceStatuses` chaqirilmaydi.

### 3.3 `revert(ModuleReplacement $r): void` — o'chirishdan oldin (observer `deleting`)
- Har qator: qurilma `InStock` **va** `model_id === to_model_id`, aks holda `ModuleReplacementConflictException` (`reason: 'changed_since'`), hujjat o'chirilmaydi (Filament'da xabar).
- `devices.model_id = from_model_id`; korobka: shu hujjatdagi `device_package_id` lar uchun, korobkaning barcha `InStock` donalari shu hujjatda bo'lsa `model_id = from_model_id`.
- `deleted` → `CalculateWarehouseBalanceFromDate::run($date)`. `restored` → qayta qo'llash (`apply`) shu himoya bilan.

Testlar (`Modules/Trade/tests/Feature/ModuleReplacementTest.php`): yaratish → `model_id`, korobka `model_id`, qoldiq (eski −N, yangi +N); qisman korobka → `partial_package`; band dona → `package_reserved`; `Sold`/`Pending` → rad; `same_module`; sana Приход'dan oldin → `before_receipt`; o'chirish → hammasi qaytadi, qoldiq tiklanadi; sotilgandan keyin o'chirish → bloklanadi; ketma-ket ikki almashtirish (GPRS → PLC → RF).

---

## 4. Sklad qoldig'i (`Modules/Inventory/app/Actions/CalculateWarehouseBalanceFromDate.php`)

`combinations` ga ikki `UNION`:
```sql
SELECT mr.date, mr.warehouse_id, mrd.from_model_id AS item_id
FROM module_replacement_devices mrd JOIN module_replacements mr ON mr.id = mrd.module_replacement_id
WHERE mr.date >= :from_date AND mr.deleted_at IS NULL
UNION
SELECT mr.date, mr.warehouse_id, mrd.to_model_id AS item_id ...
```
`transactions` ga ikki `LEFT JOIN` (`COUNT(*)` bo'yicha): `mr_out` (from) va `mr_in` (to). Yig'indi: `... - replacement_out + replacement_in`.

Test: mavjud balans testlari + yuqoridagi feature test orqali `warehouse_balances` qiymatlari.

---

## 5. Mobil API (`Modules/Mobile`)

Marshrutlar (`routes/api.php`, o'sha `auth:sanctum` + `EnsureMobileAccess` guruhida):
```
POST /api/mobile/v1/module-replacement/scan
POST /api/mobile/v1/module-replacement
```

### 5.1 `POST /module-replacement/scan`
Request: `{ "barcode": "023259110125", "new_module": "PLC" }` (`new_module` ∈ PLC|RF|GPRS).

Korobka (yoki korobkadagi dona → kengaytirilgan):
```json
{ "success": true, "data": {
  "found": true, "isPackage": true, "barcode": "C13A0161000682", "expanded_from": "023259110125",
  "from_item_id": 36, "from_item_name": "1-Фазный MA110U-GPRS",
  "to_item_id": 41, "to_item_name": "1-Фазный MA110U-PLC",
  "new_module": "PLC", "units_per_package": 10,
  "devices": [ { "barcode": "023259110125", "status": 1 }, { "barcode": "023259110126", "status": 3 } ],
  "in_stock": 9, "sold": 1, "reserved": 0,
  "can_replace": true, "reason": null } }
```
Dona (korobkasiz): `isPackage:false`, `device_id`, `status`, `from_item_*`, `to_item_*`, `can_replace`, `reason`.
Topilmadi: `{ "found": false, "isPackage": false|true, "barcode": "..." }` (skladda yo'q qurilma almashtirilmaydi).

### 5.2 `POST /module-replacement`
```json
{ "date": "2026-09-06", "warehouse_id": 1, "new_module": "PLC", "note": "...",
  "rows": [
    { "package_barcode": "C13A0161000682", "barcodes": ["023259110125", "..."] },
    { "barcodes": ["023259110200"] }
  ] }
```
201: `{ "success": true, "data": { "replacement_id": 7, "device_count": 10, "package_count": 1,
  "items": [ { "from_item_id": 36, "to_item_id": 41, "amount": 10 } ] } }`
422: `{ "success": false, "message": "Некоторые устройства нельзя заменить", "code": "REPLACEMENT_CONFLICT",
  "conflicts": [ { "barcode": "...", "reason": "partial_package" } ] }`

Fayllar: `Http/Controllers/ModuleReplacementController.php`, `Http/Requests/ScanModuleReplacementRequest.php`, `Http/Requests/StoreModuleReplacementRequest.php` (rus xabarlar), servis Trade'dagi `ModuleReplacementService` ni chaqiradi.

Testlar (`Modules/Mobile/tests/Feature/ModuleReplacementTest.php`): scan korobka/dona/kengaytirish/`can_replace=false` sabablari; store 201 + baza; 422 sabablari; rol cheklovi; validatsiya xabarlari.

`docs/mobile-api-guide.md` ga 4.6 bo'lim qo'shiladi.

---

## 6. Sotuv tomonidagi o'zgarishlar

### 6.1 Mobil `OrderDraftService`
- `groupItems`: barcode'li qurilmalar **`device->model_id`** bo'yicha guruhlanadi; barcode'siz miqdor (`amount - count(barcodes)`) mijoz `item_id` sida qoladi.
- Javobga `regrouped: [{barcode, from_item_id, to_item_id}]`.
- Narx `resolvePrice(goods[real_model_id])` (allaqachon katalogdan).
- Test: 36 deb yuborilgan, haqiqatda 41 bo'lgan qurilma → `order_items.item_id = 41`, `regrouped` to'ldirilgan.

### 6.2 Web `OrderBarcodeApp::save`
- Mavjud qurilma uchun `model_id` **qayta yozilmaydi** (`updateOrCreate` → topilsa faqat bog'lash; yangi bo'lsa qator tovari bilan yaratish).
- Qurilma modeli qator tovaridan farq qilsa: shu tovarli qatorga ko'chirish (yo'q bo'lsa katalog narxi `convertPrice` bilan yangi qator), eski qator `amount` −1, yangi +1.
- Saqlashdan keyin Filament xabari: «Устройства перенесены: 0232... (MA110U-GPRS → MA110U-PLC)».
- Test: `Modules/Trade/tests/Feature/OrderBarcodeRegroupTest.php`.

### 6.3 Korobka skani sotuvda
Butun-korobka qoidasi tufayli korobkaning skladdagi donalari bir Товар — `ScanService::scanPackage` va `OrderBarcodeApp::scanPackageBarcode` o'zgarmaydi.

---

## 7. Admin va Web (Filament, `trade` paneli)

### 7.1 Orqa eshiklar
- `DeviceResource` form: `Select::make('model_id')->disabled(fn (?Device $r) => $r && $r->status !== DeviceStatusEnum::Pending)->helperText('Товар меняется документом «Замена модуля»')`.
- `DevicePackageApp::save`: mavjud qurilmaning `model_id` iga tegilmaydi; `model_id !== package.model_id` bo'lgan mavjud qurilma ro'yxatda bo'lsa xato («Устройство ... относится к другому товару»). Yangi qurilma korobka tovari bilan yaratiladi (hozirgidek).
- Testlar: Livewire test `DevicePackageApp` uchun; `DeviceResource` form holati uchun Filament test.

### 7.2 `ModuleReplacementResource` (faqat ro'yxat / ko'rish / o'chirish)
- `Resources/ModuleReplacementResource/{ModuleReplacementResource.php, Pages/List..., Pages/View..., Tables/ModuleReplacementTable.php, Schemas/ModuleReplacementInfolist.php}`.
- Navigatsiya: `Торговля`, «Замены модулей», `heroicon-o-arrows-right-left`, sort 5 (Возвраты'dan keyin).
- Jadval: sana, sklad, yangi modul, dona soni, korobka soni, «Стандарт → Модифицированный» qisqacha.
- Infolist: hujjat maydonlari + qurilmalar korobka bo'yicha guruhlangan.
- `DeleteAction`: `revert` himoyasi buzilsa danger notification, hujjat qoladi.
- `Policies/ModuleReplacementPolicy.php` + `php artisan shield:generate --all --panel=trade`.
- `DeviceResource` infolist: «Замена модуля» bo'limi (sana, from → to, hujjatga havola), `Приход`/`Продажа` bo'limlari kabi.

---

## 8. Hujjatlar
- `docs/box-packaging-rules.md` §2 va `docs/mobile-app-tz.md` §6.3: eski xarita jadvali → yangi `[Стандарт, Модифицированный]` jadvali, `units_per_package` qiymatlari (1→12, 41→10, 11→6, 46→5, 20→6, 43→5, 36→10, 42→10, 44/45/39/40→5).
- `docs/mobile-api-guide.md`: 4.6 «Замена модуля» + `regrouped` maydoni `POST /order` javobida.
- `CONTEXT.md` va ADR allaqachon yozilgan.

---

## 9. Bosqichlar (har biri alohida commit, testlar yashil)

1. [x] **Xarita**: `ModuleTypeEnum`, `MODEL_MAP`, `detectModelId/resolveModifiedModelId/moduleOfModel` + unit testlar. Hozirgi dublikat-kalit xatosi shu yerda yopiladi.
2. [x] **Hujjat va qoldiq**: migratsiyalar, modellar, `ModuleReplacementService` (`preview/create/revert`), observer, exception, balans SQL oyoqlari + feature testlar.
3. [x] **Mobil API**: marshrutlar, request'lar, controller, testlar, `mobile-api-guide.md`.
4. [x] **Sotuv**: `OrderDraftService` qayta guruhlash + `regrouped`; `OrderBarcodeApp::save` qayta yozishni olib tashlash + ko'chirish + xabar; testlar.
5. [x] **Admin/Web**: `DeviceResource` cheklovi, `DevicePackageApp` himoyasi, `ModuleReplacementResource` (list/view/delete), qurilma tarixi bo'limi, policy + shield.
6. [x] **Hujjatlar**: `box-packaging-rules.md`, `mobile-app-tz.md` yangilanishi.

Har bosqichdan keyin: `vendor/bin/pint --dirty`, `php artisan test --compact` tegishli fayl bilan.

---

## 10. Hajmdan tashqarida (keyingi bosqichlar)
- Mobil ilovaning o'zi (UI) — bu reja faqat backend API.
- Webda yaratish/tahrirlash formasi (skanli Vue).
- Modulni ehtiyot qism sifatida skladdan ayirish / eski modulni skladga qaytarish.
- Barcode'siz miqdor qatorlari.
- Korobka skanida sotilgan donalarni ajratib ko'rsatish (`/scan` kontrakti).
