# Korobka (DevicePackage) qoidalari — qurilma turi bo'yicha

> Bu hujjat qurilmalarning korobkalarga (package) qanday ajratilishini, qaysi tur necha donadan kelishini va bu **dasturda/bazada qanday hisobga olinganini** tushuntiradi. Barcha faktlar real kod va dev bazadan (`sam_trade_6`) olingan.

---

## 0. Qisqa javob (eng muhim)

**Savol:** "Bir turdagi qurilmalar korobkada doim N ta bo'ladi — dasturda/bazada shu ko'zda tutilganmi?"

**Javob:** Avval **YO'Q** edi — endi **`goods.units_per_package` maydoni qo'shildi** (qurilma turi uchun standart korobka sig'imi).

- ✅ `goods.units_per_package` (nullable integer): Товар uchun **kutilgan** standart son (masalan Стандарт MA110P → 12, Модифицированный MA110U-PLC → 10; AJ-102 uchun `null`).
- ⚠️ Lekin korobkadagi **REAL** dona soni baribir **DINAMIK** hisoblanadi: `$package->devices()->count()` (kod: `ScanService.php`, `OrderBarcodeApp.php`, `BatchReceiptApp.php`). `units_per_package` real sonni **almashtirmaydi** — u faqat **kutilgan standart** (validatsiya/ko'rsatish/ogohlantirish uchun).
- Mockupdagi **`6/6`** dagi "6" hozircha real bog'langan donalar soni; endi `units_per_package` orqali "kutilgan 6" bilan solishtirib, **to'liq emas (4/6)** korobkani aniqlash mumkin.

**Demak:** "MA309P doim 6 talik korobka" endi tizimga ma'lum (`goods.units_per_package = 6`), lekin u **majburlanmaydi** — tizim baribir real skanlangan donalarni sanaydi, `units_per_package` esa kutilgan qiymat sifatida solishtirish uchun ishlatiladi.

---

## 1. Asosiy tushunchalar

| Tushuncha | Model / jadval | Izoh |
|---|---|---|
| **Korobka** (коробка / package) | `DevicePackage` / `device_packages` | Bir nechta bir xil turdagi qurilmani saqlovchi quti. `barcode` (`C..` bilan boshlanadi), `model_id` (qaysi tur), `container_number`, `note`. **Dona soni maydoni yo'q.** |
| **Dona / qurilma** | `Device` / `devices` | Bitta jihoz. `barcode` (`02..`), `model_id` (tur), `device_package_id` (qaysi korobkada, nullable). |
| **Tur / tovar** | `Good` / `goods` | Qurilma turi (MA309P, MA110P, ...). Korobka soni maydoni **yo'q**. |

Munosabat: `DevicePackage 1 — N Device` (`devices()` hasMany). Bir korobka = bir tur (`model_id`). Korobkadagi har bir dona ham o'sha turga tegishli.

---

## 2. Qurilma turini barcode'dan aniqlash (`detectModelId`)

Dona barcode'i `02XYYZ...` formatida (kod: `Modules/Trade/app/Services/DeviceModelResolver.php`):

| Pozitsiya | Belgi | Ma'no |
|---|---|---|
| `[0-1]` | `02` | Doimiy prefiks (bo'lmasa — noma'lum) |
| `[2]` | faza/tur | `1`=1-fazali, `3`=3-fazali 80A, `4`=3-fazali 5A, `9`=AJ-102 |
| `[3-4]` | yil | `25`=2025, `26`=2026 |
| `[5]` | modul | `0`=PLC, `8`=RF, `9`=GPRS |

`Ключ модели` (`{faza}_{modul}`) har bir modul varianti uchun `Стандарт` va `Модифицированный` Товар'ni ko'rsatadi:

| Ключ модели | Стандарт | Модифицированный |
|---|---|---|
| `1_0` | **1** — 1 Фазный MA110P (12 dona/Коробка) | **41** — 1-Фазный MA110U-PLC (10 dona/Коробка) |
| `1_8` | **42** — 1-Фазный MA110U-RF (10 dona/Коробка) | = Стандарт |
| `1_9` | **36** — 1-Фазный MA110U-GPRS (10 dona/Коробка) | = Стандарт |
| `3_0` | **11** — 3 Фазный MA309P 80A (6 dona/Коробка) | **46** — 3 - Фазный MA309P - PLC (5 dona/Коробка) |
| `3_8` | **45** — 3 - Фазный MA309P - RF (5 dona/Коробка) | = Стандарт |
| `3_9` | **44** — 3 - Фазный MA309P - GPRS (5 dona/Коробка) | = Стандарт |
| `4_0` | **39** — 5A ный 3 фазный MA310U - PLC (5 dona/Коробка) | = Стандарт |
| `4_8` | **20** — 5А ный 3 фазный MA310U (6 dona/Коробка) | **43** — 5A ный 3 фазный MA310U - RF (5 dona/Коробка) |
| `4_9` | **40** — 5A ный 3 фазный MA310U - GPRS (5 dona/Коробка) | = Стандарт |
| `[2]=9` | **2** — AJ-102 Концентратор | Almashtirilmaydi |

`detectModelId()` doim `Стандарт` Товар'ni qaytaradi. «Замена модуля» natijasi yangi modul uchun `Модифицированный` Товар'ni, u bo'lmasa `Стандарт` Товар'ni oladi. Bir xil modul tekshiruvi barcode'dagi modulga emas, Устройство'ning joriy `model_id` qiymatiga asoslanadi.

---

## 3. Qurilma turi bo'yicha korobka qoidalari (real ma'lumotdan)

Dev bazadagi (`sam_trade_6`) `device_packages` taqsimoti:

| goods.id | Tur | Korobkalar soni | Korobkadagi dona | Xulosa |
|---|---|---|---|---|
| **11** | 3 Фазный MA309P 80A | 1009 ta | **6** (1008 ta korobka 6 tadan; 1 ta bo'sh) | **Korobkali — 6 dona/korobka** |
| **20** | MA310U (3-faza 5A) | 1 ta | **6** | **Korobkali — 6 dona/korobka** |
| **1** | 1 Фазный MA110P | 0 ta | — | **Korobkasiz (Без коробки)** |
| **36** | 1-Фазный MA110U-GPRS | 0 ta | — | **Korobkasiz** |
| **2** | AJ-102 Концентратор | 0 ta | — | **Korobkasiz** |

Bu jadval tarixiy dev ma'lumotidagi real bog'lanishlarni ko'rsatadi. Joriy kutilgan Korobka sig'imi Товар'ning `goods.units_per_package` qiymatidan olinadi: Стандарт variantlar 6 yoki 12, Модифицированный variantlar 5 yoki 10 dona; AJ-102 Концентратор uchun qiymat `null`.

> ⚠️ `units_per_package` maslahat qiymati: tizim Korobkadagi real Устройство sonini dinamik sanaydi va boshqa miqdorni texnik jihatdan taqiqlamaydi.

---

## 4. Korobka qaysi turga tegishli ekani qanday aniqlanadi

Korobkaning qurilma turi **3 yo'l bilan** ma'lum, lekin **korobka barcode'idan EMAS**:

1. **`device_packages.model_id`** — korobka yaratilganda yoziladi (asosiy manba).
2. **Ichidagi donalardan** — har bir `Device.model_id` yoki uning barcode'i (`detectModelId`).
3. ❌ **Korobka barcode'i (`C..`) turni KODLAMAYDI.** Misol: MA309P (id=11) va MA310U (id=20) korobkalari bir xil `C13A01` prefiksiga ega. Kodda korobka barcode'i faqat `str_starts_with($barcode, 'C')` bilan "korobka" deb belgilanadi va bazadan qidiriladi — **turga parse qilinmaydi** (`ScanService.php:23`).

Korobka barcode namunasi: `C13A0168000215`, `container_number`: `AKF13A016-08`.

---

## 5. Korobka soni qanday ishlaydi (dinamik)

Skan oqimida (`scanPackage`):

```php
$deviceCount = $package->devices->count(); // real bog'langan donalar
'amount' => $deviceCount ?: 1,             // tur konstantasi EMAS
```

- **ПРИХОД (qabul):** korobka skanlanganda, unga bog'langan barcha donalar qo'shiladi (necha bo'lsa — `6/6`).
- **ПРОДАЖА (qisman):** foydalanuvchi korobkadan ortiqcha chiplarni o'chiradi → `4/6` ("частично"). "6" baribir o'sha korobkaning real dona soni.
- Endi tizim "kutilgan" sonni biladi (`goods.units_per_package`, 6-bo'lim), shuning uchun "6 ta bo'lishi kerak edi, 5 ta skanlandi" ni **solishtirib ko'rsatishi mumkin** — lekin bu ogohlantirish/bloklash mantig'i hozircha **avtomatik amalga oshirilmagan** (client yoki keyingi backend qadami qo'shadi).

---

## 6. Amalga oshirildi: `goods.units_per_package`

`goods` jadvaliga **`units_per_package`** (nullable integer) maydoni **qo'shildi** — qurilma turi uchun standart korobka sig'imi.

```
goods.units_per_package (dev qiymatlari):
  MA110P (id=1)       → 12
  MA110U-PLC (id=41)  → 10
  MA110U-RF (id=42)   → 10
  MA110U-GPRS (id=36) → 10
  MA309P (id=11)      → 6
  MA309P-PLC (id=46)  → 5
  MA309P-RF (id=45)   → 5
  MA309P-GPRS (id=44) → 5
  MA310U (id=20)      → 6
  MA310U-PLC (id=39)  → 5
  MA310U-RF (id=43)   → 5
  MA310U-GPRS (id=40) → 5
  AJ-102 (id=2)       → null
```

**Qayerda:**
- Migratsiya: `Modules/Trade/database/migrations/2026_06_21_120000_add_units_per_package_to_goods_table.php`
- Model: `Good` (fillable + `integer` cast) — `Item extends Good` ham meros oladi.
- Filament: `GoodResource` formasida "Кол-во в коробке" maydoni (web'da har tur uchun qo'lda kiritiladi).
- Mobil API: `GET /goods` javobida `units_per_package`; `POST /scan` korobka javobida `units_per_package` (kutilgan son).

**Foydasi (client/web tomonida ishlatish mumkin):**
1. **To'liqlik tekshiruvi:** приходда korobka `units_per_package` dan kam/ko'p bo'lsa ogohlantirish.
2. **`X/Y` aniqligi:** `Y` ni **kutilgan standart** (`units_per_package`) qilib ko'rsatish — qisman korobka (`4/6`) ma'noli bo'ladi.
3. **Avto-to'ldirish / hisobot:** yangi korobka uchun kutilgan son; "to'liq bo'lmagan korobkalar" ro'yxati.

> ⚠️ `units_per_package` — **majburiy emas, maslahatiy** qiymat. Tizim baribir real skanlangan donalarni sanaydi; bu maydon faqat solishtirish/ko'rsatish uchun. Korobka sig'imini **qattiq tekshirish** (kam bo'lsa saqlashni bloklash) hozircha amalga oshirilmagan — kerak bo'lsa alohida qo'shiladi.

---

## 7. Xulosa (jadval)

| Savol | Javob |
|---|---|
| Tur uchun kutilgan korobka sig'imi maydoni bormi? | ✅ Endi bor — **`goods.units_per_package`** (nullable) |
| Korobkadagi REAL son qanday aniqlanadi? | ✅ Dinamik — `devices()->count()` (o'zgarmadi) |
| `units_per_package` majburlanadimi? | ❌ Yo'q — maslahatiy (solishtirish/ko'rsatish uchun) |
| MA309P real holatda nechta/korobka? | 6 (1008/1009 korobka); `units_per_package=6` o'rnatildi |
| Korobka turi barcode'dan aniqlanadimi? | ❌ Yo'q — `model_id`dan yoki ichidagi donalardan |
| 1-fazali / AJ-102 korobkalimi? | 1-fazali Товар'larda `units_per_package=10` yoki `12`; AJ-102 uchun `null` |
| Mobil API da ko'rinadimi? | ✅ `GET /goods` va `POST /scan` (korobka) javoblarida |

---

*Manbalar: `Modules/Trade/app/Services/DeviceModelResolver.php`, `DevicePackage.php`, `Modules/Inventory/app/Livewire/BatchReceiptApp.php`, `Modules/Trade/app/Livewire/OrderBarcodeApp.php`, `Modules/Mobile/app/Services/ScanService.php`, dev DB `sam_trade_6`.*
