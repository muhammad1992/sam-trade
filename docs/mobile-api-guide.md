# SAM-TRADE Mobil API — Integratsiya qo'llanmasi

> Bu hujjat **Android (Kotlin) ilovasini quradigan** dasturchi (yoki Claude) uchun. Backend (Laravel `Mobile` moduli) tomonidan taqdim etilgan `/api/mobile/v1/...` REST API'ni hujjatlaydi. Barcha endpoint, request/response shakli va xato formatlari **real implementatsiyaga** mos.
>
> UI tili rus, lekin API maydon nomlari ingliz tilida. Ilova faqat **Android** (UROVO sanoat skaneri yoki oddiy telefon), portret 360×720dp, scan-first.

---

## 1. Umumiy ma'lumot

| Parametr | Qiymat |
|---|---|
| Base URL | `{BASE_URL}/api/mobile/v1` (LAN dev: `http://192.168.0.44:8000/api/mobile/v1`) |
| Format | JSON |
| Auth | Bearer token (Laravel Sanctum) |
| Majburiy header'lar | `Accept: application/json`, (himoyalangan endpointlarda) `Authorization: Bearer <token>` |
| Til | javob label'lari rus tilida |

> ⚠️ **`Accept: application/json` har doim yuborilsin.** Aks holda auth xatolarida Laravel JSON o'rniga HTML/redirect qaytarishi mumkin.

### Kim kira oladi
Ilovaga **faqat 2 rol** kiradi: `storekeeper` (Складщик) va `director` (Директор). Boshqa rollar `403 ROLE_FORBIDDEN` oladi. Mavjudlik tasdig'ida omborchi o'zinikini, direktor barchasini ko'radi va bekor qiladi.

---

## 2. Javob formati (envelope)

### Muvaffaqiyat
```json
{ "success": true, "data": { /* ... */ } }
```
`data` obyekt yoki massiv bo'lishi mumkin.

### Biznes/auth xatosi (controller darajasida)
```json
{ "success": false, "message": "Текст для пользователя", "code": "MACHINE_CODE" }
```

### Validatsiya xatosi (422) — Laravel standarti
```json
{
  "message": "Выберите склад (and 1 more error)",
  "errors": {
    "warehouse_id": ["Выберите склад"],
    "rows": ["Добавьте хотя бы одно устройство"]
  }
}
```

### Autentifikatsiyasiz (token yo'q/yaroqsiz) — 401, Laravel standarti
```json
{ "message": "Unauthenticated." }
```

> **Client uchun muhim:** 3 xil xato shakli bor — (a) `{success:false, message, code}` (biznes/403/401-credentials), (b) `{message, errors}` (422 validatsiya), (c) `{message:"Unauthenticated."}` (401 token). Client uchalasini ham handle qilsin (8-bo'limga qarang).

### HTTP status kodlari
| Kod | Ma'no |
|---|---|
| 200 | OK |
| 201 | Yaratildi (receipt/order/customer) |
| 401 | Token yo'q/yaroqsiz yoki login/parol xato |
| 403 | Rol ruxsatsiz (`ROLE_FORBIDDEN`) |
| 422 | Validatsiya xatosi |
| 500 | Server xatosi |

---

## 3. Autentifikatsiya oqimi

1. `POST /auth/login` → `token` olinadi.
2. Token **xavfsiz saqlanadi** (Android EncryptedSharedPreferences / Keystore).
3. Har himoyalangan so'rovga `Authorization: Bearer <token>` qo'shiladi.
4. 401 kelsa → token eskirgan → login ekraniga qaytariladi (saqlanmagan ma'lumot navbatda qoladi).

---

## 4. Endpoint'lar

### 4.1 Auth

#### `POST /auth/login` — kirish (token yo'q)
**Request:**
```json
{ "username": "skladchik1", "password": "secret" }
```
**200 OK:**
```json
{
  "success": true,
  "data": {
    "token": "12|aBcDef0123...plainTextToken",
    "user": { "id": 7, "name": "Иван", "username": "skladchik1", "roles": ["storekeeper"] }
  }
}
```
**401** (login yoki parol xato):
```json
{ "success": false, "message": "Неверный логин или пароль", "code": "INVALID_CREDENTIALS" }
```
**403** (ruxsatsiz rol, masalan `seller`):
```json
{ "success": false, "message": "Доступ запрещён для вашей роли", "code": "ROLE_FORBIDDEN" }
```

#### `GET /auth/me` — joriy foydalanuvchi (Bearer)
**200 OK:**
```json
{ "success": true, "data": { "id": 7, "name": "Иван", "username": "skladchik1", "roles": ["storekeeper"] } }
```

#### `POST /auth/logout` — chiqish (Bearer)
Joriy token o'chiriladi.
```json
{ "success": true, "data": { "message": "Вы вышли из системы" } }
```

---

### 4.2 Reference (ma'lumotnoma) — barchasi Bearer

#### `GET /warehouses`
```json
{ "success": true, "data": [ { "id": 1, "name": "Склад" }, { "id": 2, "name": "Офис" } ] }
```
> Standart sklad: `id = 1` ("Склад").

#### `GET /goods`
Tovar turlari (qo'lda tanlash / noma'lum barcode uchun). `units_per_package` — tur uchun standart korobka sig'imi (korobkasiz turlarda `null`).
```json
{ "success": true, "data": [
  { "id": 11, "name": "3 Фазный MA309P 80A", "units_per_package": 6 },
  { "id": 1, "name": "1 Фазный MA110P", "units_per_package": null }
] }
```

#### `GET /customers?q=<qidiruv>`
Mijozlar ro'yxati. `q` — ism yoki telefon bo'yicha (ixtiyoriy, bo'lmasa hammasi, maksimal 50 ta).
```json
{ "success": true, "data": [
  { "id": 5, "name": "ООО \"СветТехно\"", "phone": "+998 93 345 67 89" },
  { "id": 8, "name": "ИП Алиев Р.Т.", "phone": null }
] }
```

#### `POST /customers` — yangi mijoz
**Request:** `name` majburiy, `phone` ixtiyoriy.
```json
{ "name": "ООО Новый", "phone": "+998 90 000 00 00" }
```
**201 Created:**
```json
{ "success": true, "data": { "id": 42, "name": "ООО Новый", "phone": "+998 90 000 00 00" } }
```

---

### 4.3 Scan (skanlash) — Bearer

#### `POST /scan` — bitta barcode
**Request:**
```json
{ "barcode": "023250110125", "mode": "prodaja" }
```
| Maydon | Majburiy | Izoh |
|---|---|---|
| `barcode` | ha | skanlangan kod |
| `mode` | yo'q | `prihod` yoki `prodaja` (hozircha javobga ta'sir qilmaydi) |

**200 OK** — `data` quyidagi **5 holatdan biri** (5-bo'limga qarang):
```json
{ "success": true, "data": { "found": true, "isPackage": true, "barcode": "C13A01610006827",
  "item_id": 11, "item_name": "3 Фазный MA309P 80A", "units_per_package": 6,
  "barcodes": ["023250110125","023250110126"],
  "devices": [{"barcode":"023250110125","status":0},{"barcode":"023250110126","status":1}],
  "amount": 2 } }
```

#### `POST /scan/batch` — ko'p barcode (ML Kit foto natijasi)
Foto-skan **qurilmada (ML Kit)** barcode'larga ajratiladi, so'ng bu endpoint orqali serverda tekshiriladi.
**Request:**
```json
{ "barcodes": ["023250110125", "C13A01610006827", "999"], "mode": "prihod" }
```
**200 OK:**
```json
{ "success": true, "data": { "results": [
  { "found": false, "isPackage": false, "barcode": "023250110125", "item_id": 11, "item_name": "3 Фазный MA309P 80A", "units_per_package": 6 },
  { "found": true, "isPackage": true, "barcode": "C13A01610006827", "item_id": 11, "item_name": "...", "units_per_package": 6, "barcodes": ["..."], "amount": 6 },
  { "found": false, "isPackage": false, "barcode": "999" }
] } }
```
`results` tartibi kirish `barcodes` tartibiga mos.

---

### 4.4 Receipt — ПРИХОД (qabul) — Bearer

#### `POST /receipt`
Qutilar/donalarni skladga qabul qilish. Qurilmalar `InStock` holatiga o'tadi, sklad qoldig'i oshadi. **Narx (cost) yuborilmaydi** — keyin webda to'ldiriladi.

**Request:** `package_barcode` — **HAR ROW ichida** (top-level EMAS), chunki bitta korobka faqat **bitta modelga** tegishli. Korobka qatori: `package_barcode` + shu model devices. Qutisiz qator: `package_barcode`siz. Shu tarzda bitta приходда **korobka + "Без коробки"** birga bo'la oladi.
```json
{
  "request_key": "b203e69b-f04b-477c-9783-7c3d58177bf4",
  "date": "2026-06-21",
  "warehouse_id": 1,
  "rows": [
    { "item_id": 11, "amount": 6, "package_barcode": "C13A01610006827", "barcodes": ["023250110125","023250110126","023250110127","023250110128","023250110129","023250110134"] },
    { "item_id": 1, "amount": 1,  "barcodes": ["021250120001"] }
  ]
}
```
| Maydon | Majburiy | Izoh |
|---|---|---|
| `request_key` | yo'q, yangi client yuboradi | UUID; aynan bir saqlash urinishi va uning retry'lari uchun o'zgarmaydi |
| `date` | yo'q | bo'lmasa server `now()` |
| `warehouse_id` | **ha** | mavjud sklad id |
| `rows[].item_id` | **ha** | tovar id (`goods`) |
| `rows[].package_barcode` | yo'q | quti SN (`C..`) — shu qatorning device'lari shu qutiga bog'lanadi. **Bitta `package_barcode` faqat bitta `item_id` bilan ishlatilishi mumkin**, aks holda `422` |
| `rows[].amount` | **ha** | hujjat miqdori; raqamlar soni bundan ko'p bo'lsa xato, avtomatik oshirilmaydi |
| `rows[].barcodes` | yo'q | qurilma barcode'lari massivi |

**201 Created:** (`package_count` — bog'langan korobkalar soni)
```json
{ "success": true, "data": { "receipt_ids": [101, 102], "device_count": 7, "package_count": 1 } }
```

> Kirim istalgan statusdan `InStock` qiladi. Yangi raqam turi barcode'dan aniqlanmasa yaratilmaydi; mavjud qurilmaning tovari saqlanadi. Miqdor, identifikator yoki korobka xatosi `422 {message, errors}` qaytaradi; butun kirim bir tranzaksiyada saqlanadi.

`receipt` va `order` uchun qayta yuborish qoidasi: ayni foydalanuvchi, endpoint,
`request_key` va payload takrori saqlangan `201` natijasini qaytaradi; yangi hujjat,
qoldiq yoki qurilma holati amali yaratilmaydi. Bir vaqtda kelgan takrorlar ham DB unique
cheklovi bilan shu natijaga birlashtiriladi. Kalit boshqa payload bilan kelsa
`422 errors.request_key`, boshqa foydalanuvchiga tegishli bo'lsa `403` qaytadi.
Natija va hujjat bir tranzaksiyada saqlanadi: xatoda ikkalasi ham rollback bo'ladi.
`mobile_save_requests` faqat idempotentlik ma'lumotlarini saqlaydi: `operation`,
`request_key`, `created_by`, `payload_hash` va `result`. Request tarkibi bu jadvalda
saqlanmaydi. `payload_hash` validatsiyadan o'tgan tarkibdan, `request_key` chiqarib
tashlangach hisoblanadi; retry/ziddiyat tekshiruvi shu hashga tayanadi. Payload ustunini
olib tashlash eski kalit, hash va javoblarni o'zgartirmaydi, eski retry'lar ham ishlaydi.
Network/5xx javobida aynan shu kalit va payload bilan qayta yuborish kerak; tarkib,
sklad yoki mijoz o'zgarsa yangi kalit beriladi. Kalitsiz yoki `null` kalitli eski
client so'rovlari qabul qilinadi, ammo takroriy yozuvdan himoyalanmaydi.

**Asl request va xatolar jurnali:** `mobile_save_request_attempts` har bir
autentifikatsiyadan va rol tekshiruvidan o'tgan `POST /receipt` yoki `POST /order`
so'rovini validatsiya va biznes tranzaksiyasidan oldin yozadi. Muvaffaqiyat, `422`,
`500`, retry, kalit ziddiyati hamda kalitsiz/noto'g'ri kalitli so'rovlar alohida
yozuv bo'ladi. Biznes rollback'i bu yozuvni o'chirmaydi.

- `raw_body` — kelgan HTTP body aynan o'zi: ortiqcha maydon, bo'shliq, noto'g'ri
  qiymat va buzilgan JSON ham saqlanadi; validatsiya yoki JSON qayta kodlashidan o'tmaydi.
  Oddiy matnda `raw_body_encoding = utf-8`; haqiqiy NUL bayti yoki noto'g'ri UTF-8
  bo'lsa, baytlar yo'qolmasligi uchun `base64` ishlatiladi.
- `operation`, `created_by`, `content_type`, `created_at` so'rovni aniqlaydi.
  Indekslangan `request_key` ustuniga faqat yaroqli UUID yoziladi; aks holda `null`,
  noto'g'ri kalitning asl qiymati esa body ichida qoladi.
- `response_status`, `response_body`, `exception_class`, `exception_message` va
  `completed_at` javob tayyor bo'lganda yoziladi. Worker to'xtasa yoki javobni DBga
  yozish bajarilmasa, `completed_at = null` qoladi; bu hujjat saqlanmaganini bildirmaydi.
- Birinchi jurnal yozuvi DBga yozilmasa biznes saqlash boshlanmaydi. Javobni jurnalga
  yozishda DB xatosi bo'lsa u report qilinadi, asl HTTP javob va oldingi raw yozuv saqlanadi.

Request tarkibi faqat middleware yozadigan `mobile_save_request_attempts.raw_body`
ustunida saqlanadi. Jurnal katta body'ni qisqartirmaydi; hajm limiti oshganda eski
urinishlar quyidagi jadval bo'yicha tozalanadi.
Jurnal ishga tushishidan oldingi so'rovlarning asl body'sini orqaga qarab tiklab
bo'lmaydi. `Authorization` header'i yozilmaydi.

**Jurnalni hajm bo'yicha tozalash:** scheduler har kuni O'zbekiston vaqti bilan
soat 02:00 da (`Asia/Tashkent`, `0 2 * * *`)
`mobile:prune-save-request-attempts` buyrug'ini bajaradi. Jurnal hajmi 100 MBdan
oshsa, eng eski `created_at`, so'ng `id` tartibida limitgacha yetarli yozuvlar
o'chiriladi; har bir o'chirishda ko'pi bilan 500 yozuv olinadi. Body'lar PHP
xotirasiga yuklanmaydi. `mobile_save_requests` kalitlari va natijalari tozalanmaydi,
shuning uchun jurnal o'chirilgandan keyin ham eski retry himoyasi ishlaydi.

```dotenv
MOBILE_SAVE_REQUEST_ATTEMPTS_MAX_MB=100
```

Bu qiymat `mobile.request_attempts.max_size_mb` konfiguratsiyasiga yuklanadi.
Jadval `dailyAt('02:00')->timezone('Asia/Tashkent')` orqali belgilangan.
1 MB = 1 048 576
bayt. Hajm SQL orqali saqlangan `raw_body`, `response_body`, `exception_class`,
`exception_message`, `content_type`, `operation`, `raw_body_encoding` va UUIDning
matn ko'rinishidagi baytlari yig'indisidan hisoblanadi. Base64 body uchun saqlangan
base64 matn hajmi olinadi. Indeks, qatorning ichki tuzilishi va diskda ajratilgan
bo'sh joy bu limitga kirmaydi. PostgreSQL oddiy `DELETE`dan keyin disk faylini darhol
kichraytirmasligi mumkin; bo'shagan joy keyingi yozuvlarga qayta ishlatiladi.

Oxirgi 7 kunda yaratilgan barcha urinishlar, jumladan javobi yozilmaganlari ham,
saqlanadi. Tozalash vaqtidan roppa-rosa 7 kun oldingi chegara ham saqlanadi;
faqat undan oldin yaratilgan yozuvlar, jumladan tugallanmaganlari o'chirilishi mumkin.
Bu minimal bir haftalik saqlash muddati qat'iy, env orqali o'zgarmaydi.
Buyruq boshida hajm bir marta o'lchanadi; yangi trafik keyingi ishga tushishda
hisobga olinadi. Shu sabab oxirgi 7 kunning o'zi limitdan ortiq joy olsa, limit
vaqtincha oshishi mumkin; o'chirishga yaroqli yozuv qolmasa buyruq ogohlantirish
chiqarib tugaydi. Bu qat'iy disk kvotasi emas.

Buyruq standart cache orqali parallel bajarilishdan himoyalangan; schedulerda ham
`withoutOverlapping()` ishlatiladi. Bir nechta server bo'lsa, ular umumiy `database`
yoki `redis` cache'dan foydalanishi kerak. Qo'lda bajarish ham shu himoyadan o'tadi
va sozlangan limitga muvofiq yozuvlarni **haqiqatan o'chiradi**:

```sh
php artisan mobile:prune-save-request-attempts
```

Avtomatik ishga tushishi uchun serverda Laravel scheduler ishlashi kerak. Masalan,
quyidagi cron Laravelni har daqiqada chaqiradi (`/path/to/sam-trade` ni haqiqiy
backend katalogiga almashtiring); jurnal tozalash faqat belgilangan 02:00 da ishlaydi:

```cron
* * * * * cd /path/to/sam-trade && php artisan schedule:run >> /dev/null 2>&1
```

Deployda `(created_at, id)` indeksini qo'shadigan
`2026_09_16_173206_add_created_at_index_to_mobile_save_request_attempts_table.php`
migration'ini bajaring, env sozlamalarini kiriting va `php artisan config:cache`
bilan konfiguratsiyani yangilang.
`php artisan schedule:list` bilan ro'yxatdan o'tgan jadvalni ko'rish mumkin.
Production cron va migration bu lokal o'zgarish doirasida bajarilmagan.

Oxirgi xato yoki javobi hali yozilmagan urinishlarni PostgreSQL'da ko'rish:

```sql
SELECT id, created_at, operation, request_key, created_by,
       response_status, exception_class, exception_message, completed_at
FROM mobile_save_request_attempts
WHERE response_status >= 400 OR completed_at IS NULL
ORDER BY id DESC
LIMIT 50;
```

Tanlangan `id` uchun asl body'ni baytlar sifatida olish (`123` ni kerakli IDga almashtiring):

```sql
SELECT CASE WHEN raw_body_encoding = 'base64'
            THEN decode(raw_body, 'base64')
            ELSE convert_to(raw_body, 'UTF8') END AS request_bytes
FROM mobile_save_request_attempts
WHERE id = 123;
```

Natija `bytea`: DB klientida binary qiymatni faylga eksport qiling. `utf-8` yozuvlarni
o'qish uchun `raw_body` ustunini to'g'ridan-to'g'ri ochish mumkin; aynan asl body kerak
bo'lsa JSON'ni qayta formatlamang.

Bu himoya va jurnal uchun `2026_09_16_163935_create_mobile_save_requests_table.php`,
`2026_09_16_165807_add_payload_to_mobile_save_requests_table.php`,
`2026_09_16_170656_create_mobile_save_request_attempts_table.php` va
`2026_09_16_172422_drop_payload_from_mobile_save_requests_table.php` migration'lari
bajarilishi kerak. Oxirgi migration ledgerdagi `payload` ustuni va undagi eski
validatsiyalangan nusxalarni olib tashlaydi; kalitlar, hashlar, javoblar va middleware
jurnali saqlanadi. Rollback ustunni qayta yaratadi, o'chirilgan qiymatlarni tiklamaydi.
Katta saqlashlar uchun Octane bajarish limiti
`OCTANE_MAX_EXECUTION_TIME` orqali sozlanadi (default `120` soniya, barcha so'rovlarga).
RoadRunner bu limitni server boshlanishida oladi: config cache yangilangach master
processni qayta ishga tushirish kerak, faqat `octane:reload` yetarli emas. Proksi
limitlari alohida; timeout bo'lsa ayni payload/kalit bilan retry qilish qoidasi saqlanadi.

---

### 4.5 Order — ПРОДАЖА (sotuv qoralamasi) — Bearer

#### `POST /order`
Sotuv **qoralamasi (draft)** yaratiladi: `status = PROCESSING (В обработке)`. Qurilmalar saqlashda `Reserved`, webda buyurtma yakunlanganda `Sold` bo'ladi.

> 🛡️ **Himoya:** faqat skladda mavjud (`InStock`) qurilmani sotish mumkin. **Sotilgan** (`Sold`) yoki **skladda yo'q** barcode bo'lsa → `422 STOCK_CONFLICT` (7-bo'lim). **All-or-nothing**: bitta barcode muammoli bo'lsa, butun sotuv rad etiladi.

> **Narx (muhim):** Mobil ilova narx **YUBORMAYDI**. Backend har bir tovar narxini **katalogdan avtomat to'ldiradi** (`goods.price`) va buyurtma valyutasiga (**UZS**) konvertatsiya qiladi — webdagi kabi. UZS tovar narxi to'g'ridan, USD tovar joriy kursda UZS'ga o'giriladi. Mobil UI narxni ko'rsatmaydi; u faqat buyurtmaga yoziladi (web operatori to'lov/сдача/chegirmani keyin kiritadi).

**Request:**
```json
{
  "request_key": "fb786974-251a-484f-834a-96b9167f50b3",
  "customer_id": 5,
  "warehouse_id": 1,
  "date": "2026-06-21",
  "note": null,
  "items": [
    { "item_id": 11, "amount": 6, "barcodes": ["023250110125","023250110126","023250110127","023250110128","023250110129","023250110134"] },
    { "item_id": 11, "amount": 4, "barcodes": ["023250110140","023250110141","023250110142","023250110143"] },
    { "item_id": 1,  "amount": 2, "barcodes": ["023250120001","023250120002"] }
  ]
}
```
| Maydon | Majburiy | Izoh |
|---|---|---|
| `request_key` | yo'q, yangi client yuboradi | UUID; retry'da oldingi natijani qaytaradi, band qilingan qurilmalarni qayta sotmaydi |
| `customer_id` | yo'q | mavjud mijoz id; **null bo'lishi mumkin** ("Без клиента") |
| `warehouse_id` | **ha** | sklad id |
| `date` | yo'q | bo'lmasa `now()` |
| `note` | yo'q | izoh |
| `items[].item_id` | **ha** | tovar id (`goods`) |
| `items[].amount` | yo'q | dona; barcode bo'lsa avto = barcode soni |
| `items[].barcodes` | yo'q | qurilma barcode'lari massivi |

> **Qisman quti:** to'liq quti skanlangach foydalanuvchi ortiqcha donalarni o'chirsa, client shunchaki `barcodes` massivini qisqartirib yuboradi (masalan 6 o'rniga 4). Quti SN alohida yuborilmaydi — backend dona-darajasida ishlaydi.

**201 Created:** (`total_amount` — backend hisoblagan jami summa, UZS)
```json
{ "success": true, "data": { "order_id": 42, "item_count": 3, "device_count": 12,
  "total_amount": 1514950, "regrouped": [] } }
```

Backend barcode'li qurilmalarni request'dagi `item_id` emas, qurilmaning haqiqiy `model_id`si bo'yicha sotadi. Barcode'siz qoldiq miqdor request'dagi Товар qatorida qoladi. Qurilma boshqa Товар'ga o'tkazilsa, haqiqiy Товар'ning katalog narxi ishlatiladi va javobdagi `regrouped` operatorga farqni ko'rsatadi:
```json
{ "regrouped": [
  { "barcode": "021259110301", "from_item_id": 36, "to_item_id": 41 }
] }
```

---

### 4.6 Замена модуля — Bearer

Skladdagi (`InStock`) qurilmalarning moduli almashtiriladi. Hujjatdagi barcha qurilmalar uchun bitta yangi modul tanlanadi: `PLC`, `RF` yoki `GPRS`. Qurilma statusi o'zgarmaydi, ammo u yangi Товар'ga o'tadi va sklad qoldig'i eski Товар'dan yangi Товар'ga ko'chadi.

#### `POST /module-replacement/scan`

Barcode'ni almashtirish imkoniyatini tekshiradi. Oddiy `POST /scan` kontraktiga ta'sir qilmaydi.

**Request:**
```json
{ "barcode": "021259110125", "new_module": "PLC" }
```

Korobka yoki korobkadagi dona skanlanganda butun korobka qaytadi. `expanded_from` — korobkani ochishga sabab bo'lgan qurilma barcode'i; korobkaning o'zi skanlansa `null`.

**200 OK:**
```json
{
  "success": true,
  "data": {
    "found": true,
    "isPackage": true,
    "barcode": "C13A0161000682",
    "expanded_from": "021259110125",
    "from_item_id": 36,
    "from_item_name": "1-Фазный MA110U-GPRS",
    "to_item_id": 41,
    "to_item_name": "1-Фазный MA110U-PLC",
    "new_module": "PLC",
    "units_per_package": 10,
    "devices": [
      { "barcode": "021259110125", "status": 1 },
      { "barcode": "021259110126", "status": 3 },
      { "barcode": "021259110127", "status": 1 }
    ],
    "in_stock": 2,
    "sold": 1,
    "reserved": 0,
    "can_replace": true,
    "reason": null
  }
}
```

Korobkasiz dona uchun `isPackage=false`, `device_id`, `status`, `from_item_*`, `to_item_*`, `can_replace` va `reason` qaytadi.

Topilmagan barcode:
```json
{ "success": true, "data": { "found": false, "isPackage": false, "barcode": "021259119999" } }
```

`can_replace=false` sabablari:

| `reason` | Ma'nosi |
|---|---|
| `not_in_stock` | Qurilma skladda emas |
| `reserved` | Dona sotuv uchun band |
| `sold` | Dona sotilgan |
| `package_reserved` | Korobkada band dona bor |
| `same_module` | Tanlangan modul joriy Товар moduliga teng |
| `unknown_model` | Joriy Товар modul xaritasida yo'q |
| `no_target` | Barcode fazasi va tanlangan modul uchun maqsad Товар yo'q |

#### `POST /module-replacement`

Faqat skanlangan dona/korobkalarni bitta tranzaksiyada almashtiradi. Korobkaning barcha `InStock` donalari bitta hujjatda yuborilishi shart; sotilgan donalar eski Товар'da qoladi.

**Request:**
```json
{
  "date": "2026-09-06",
  "warehouse_id": 1,
  "new_module": "PLC",
  "note": "Плановая замена",
  "rows": [
    {
      "package_barcode": "C13A0161000682",
      "barcodes": ["021259110125", "021259110127"]
    },
    {
      "barcodes": ["021259110200"]
    }
  ]
}
```

| Maydon | Majburiy | Izoh |
|---|---|---|
| `date` | yo'q | `YYYY-MM-DD`; bo'lmasa bugungi sana |
| `warehouse_id` | yo'q | bo'lmasa asosiy sklad (`id=1`) |
| `new_module` | **ha** | `PLC`, `RF` yoki `GPRS` |
| `note` | yo'q | hujjat izohi |
| `rows` | **ha** | kamida bitta qator |
| `rows[].package_barcode` | yo'q | korobka barcode'i |
| `rows[].barcodes` | **ha** | kamida bitta qurilma barcode'i; miqdorsiz |

**201 Created:** `items` bir xil eski/yangi Товар juftligi bo'yicha guruhlanadi.
```json
{
  "success": true,
  "data": {
    "replacement_id": 7,
    "device_count": 3,
    "package_count": 1,
    "items": [
      { "from_item_id": 36, "to_item_id": 41, "amount": 3 }
    ]
  }
}
```

Biznes konflikti butun so'rovni bekor qiladi:
```json
{
  "success": false,
  "message": "Некоторые устройства нельзя заменить",
  "code": "REPLACEMENT_CONFLICT",
  "conflicts": [
    { "barcode": "C13A0161000682", "reason": "partial_package" }
  ]
}
```

Store yuqoridagi sabablar bilan birga `not_found`, `before_receipt` va `partial_package` sabablarini ham qaytarishi mumkin. `changed_since` faqat hujjat keyinchalik admindan o'chirilayotganda ishlatiladi. Request formati noto'g'ri bo'lsa Laravel standartidagi `422 {message, errors}` ruscha xabarlar bilan qaytadi.

---

### 4.7 Mavjudlik tasdig'i — Bearer

`POST /stock-confirmations` miqdor yoki narx harakati yaratmaydi. Bitta korobka yoki korobkasiz ro'yxat; har bir qurilma alohida skanlanadi.

```json
{"request_key":"b203e69b-f04b-477c-9783-7c3d58177bf4","package_barcode":"C100","barcodes":["023260123456","unresolved"],"note":null}
```

`package_barcode` va `note` ixtiyoriy. 1–1000 barcode yuboriladi. Javob `201 {success:true,data:{id,package_id,accepted:[{device_id,barcode,status}],errors:[{barcode,reason}]}}`. Reserved saqlanadi; qolgan statuslar InStock bo'ladi. To'g'ri raqamlar birga saqlanadi; xatolar `unknown_model`, `identity_conflict`, `package_model_mismatch`, `already_packaged` sabablarini ko'rsatadi. Yangi korobkada turli tovarlar bo'lsa butun so'rov validatsiyadan o'tmaydi.

Ayni `request_key` va payload takrori oldingi natijani qaytaradi, qayta status yozmaydi. Kalit boshqa payload bilan kelsa 422, boshqa foydalanuvchiga tegishli bo'lsa 403. Network/5xx holatida aynan shu kalit bilan takrorlash kerak.

- `GET /stock-confirmations?page=1`: `data.items` va `data.next_page`; sahifada 25 yozuv, yangilari avval. Omborchi o'zinikini, direktor barchasini ko'radi.
- `GET /stock-confirmations/{id}`: hujjat, `created_by`, `confirmed_at`, `cancelled_at/by`, bekor sababi, accepted/errors va tasdiq vaqtidagi `devices` nusxalari.
- `POST /stock-confirmations/{id}/cancel`, body `{"reason":"Ошибочный скан"}` yoki `{}`: butun tasdiq bekor qilinadi. Bir qurilmada keyingi amal bo'lsa 422 va hech biri bekor qilinmaydi. Huquq yetmasa 403. Takroriy bekor qilish xavfsiz, tarix o'chirilmaydi.

---

### 4.8 Offline katalog — Bearer, storekeeper/director

`GET /catalog/packages` va `GET /catalog/devices` barcha statusdagi yozuvlarni beradi.
Parametrlar: `since` nullable ISO-8601 sana-vaqt (offset yoki Z bilan), `after_id`
integer ≥0 (default 0), `limit` integer 1..10000 (default 5000). Noto'g'ri parametr →422;
tokensiz →401; boshqa rol →403.

```json
{"success":true,"data":{"server_time":"2026-09-25T15:04:05+05:00","next_after_id":5000,
"items":[{"id":1,"barcode":"C13A01610006827","model_id":7}]}}
```

Devices elementi: `{"id":1,"barcode":"021000001","model_id":7,"status":1,"package_id":null}`.
Barcha sonlar integer, package_id nullable (devices.device_package_id).

Full: since yuborilmaydi. Delta: oldingi muvaffaqiyatli roundning birinchi
javobidagi server_time aynan qaytariladi; telefon uni parse/qayta formatlamaydi.
Server since'ni app timezone'ga o'tkazadi va `updated_at >= since − 10 daqiqa`
filtrini ishlatadi (soniya aniqligi va parallel o'zgarishlar uchun overlap).
Sahifalar `id > after_id`, id bo'yicha o'sish tartibida. Keyingi sahifa bo'lsa
next_after_id shu sahifaning oxirgi id'si; aks holda null. Server_time har
so'rov boshida olinadi; round uchun faqat birinchi javob kursori saqlanadi.
Avval barcha packages, keyin devices sahifalari olinadi. Full natija atomik
almashtiriladi, delta upsert qilinadi. Hard delete delta'da yo'q: client har
24 soatda full bilan tozalaydi. Delta intervali 5 daqiqa, faqat ilova ochiq/onlayn.

---

## 5. Barcode turlari va scan kontrakti

### 5.1 Barcode turlari
| Prefiks | Tur | Misol |
|---|---|---|
| `C...` | **Quti** (DevicePackage) | `C13A01610006827` |
| `02...` | **Dona** (Device) | `023250110125` |

### 5.2 Scan natijasining 5 holati
`/scan` (va `/scan/batch` ichidagi har element) doim `found` va `isPackage` qaytaradi — client ularga qarab ajratadi:

| # | Holat | JSON | Client harakati |
|---|---|---|---|
| 1 | **Quti topildi** | `{found:true, isPackage:true, barcode, item_id, item_name, units_per_package, barcodes:[...], devices:[{barcode,status}], amount}` | Quti kartasi + barcha donalarni qo'sh. `devices` — `barcodes` bilan bir xil tartibda, har donaning `status`i (3-holatdagi qiymatlar); Приход Korobka rejimi 0 va 5 ni belgilaydi |
| 2 | **Quti topilmadi** | `{found:false, isPackage:true, barcode}` | "Noma'lum quti" — ogohlantirish |
| 3 | **Dona topildi** | `{found:true, isPackage:false, device_id, barcode, factory_number, package_barcode, item_id, item_name, units_per_package, status}` | Donani "Без коробки"ga qo'sh. `status`: 0=Ожидается, **1=InStock** (sotsa bo'ladi), **2=Reserved** (band), **3=Sold**, 4=Брак, 5=Возврат. Faqat InStock sotiladi |
| 4 | **Dona topilmadi, model aniqlandi** | `{found:false, isPackage:false, barcode, item_id, item_name, units_per_package}` | "Без коробки"ga (model bo'yicha) qo'sh |
| 5 | **Umuman tanilmadi** | `{found:false, isPackage:false, barcode}` | Xato ko'rsatiladi; qo'lda tovar tanlab raqamni yaratish mumkin emas |

> **Maydon mavjudligi:** `item_id` / `item_name` / `units_per_package` faqat 1,3,4-holatlarda bor (`units_per_package` korobkasiz turlarda `null`). `barcodes`/`devices`/`amount` faqat 1-holatda (bo'sh korobkada `[]`). `device_id`/`factory_number`/`package_barcode` faqat 3-holatda (`package_barcode` korobkasiz donada `null`). Client mavjud bo'lmagan maydonni `null` deb qabul qilsin.

### 5.3 detectModelId (barcode → tovar)
Dona barcode `02XYYZ...`: `[2]` = faza (`1`/`3`/`4`/`9`), `[5]` = modul (`0`=PLC, `8`=RF, `9`=GPRS). Server bu mantiq orqali noma'lum barcode'dan ham `item_id` aniqlaydi (4-holat). Client buni o'zi hisoblamaydi — serverga ishonadi.

---

## 6. Biznes oqimlar (eslatma)

```
ПРИХОД (POST /receipt)   → Device = InStock, sklad qoldig'i OSHADI
ПРОДАЖА (POST /order)    → Order = PROCESSING(2), Device = Reserved (BAND), qoldiq O'ZGARMAYDI
                            → keyin WEBDA operator narx/to'lovni kiritib COMPLETED qiladi
                            → o'shanda Device = Sold, qoldiq KAMAYADI
                            → bekor qilish oldingi holatni tiklaydi; keyingi amal bo'lsa rad etiladi
```
- Mobil ilova = **qoralama yaratuvchi**. Narx, valyuta, to'lov, сдача, долг — mobil UI'da **yo'q**.
- Skan **optimistik**: natija darhol ekranga qo'shiladi; server javobi keyin keladi.
- **Dublikat skan**: client o'zi tekshiradi (ro'yxatda bor barcode qayta qo'shilmaydi).

---

## 7. Xato kodlari (machine codes)

| `code` | HTTP | Ma'no |
|---|---|---|
| `INVALID_CREDENTIALS` | 401 | login yoki parol xato |
| `ROLE_FORBIDDEN` | 403 | rol ruxsatsiz (storekeeper/director emas) |
| `STOCK_CONFLICT` | 422 | sklad qoidasi buzildi — `conflicts[]` ro'yxatiga qarang (quyida) |
| *(yo'q, `errors` bor)* | 422 | validatsiya — `errors` obyektidan maydon xatolarini ol |
| *(`message:"Unauthenticated."`)* | 401 | token yo'q/eskirgan → re-login |

### `STOCK_CONFLICT` javob formati
`POST /order` sklad himoyasini buzganda qaytaradi (422); kirim standart validatsiya xatosidan foydalanadi:
```json
{
  "success": false,
  "code": "STOCK_CONFLICT",
  "message": "Некоторые устройства нельзя продать (продано или нет на складе)",
  "conflicts": [
    { "barcode": "023250110125", "reason": "sold" },
    { "barcode": "023259999999", "reason": "not_in_stock" }
  ]
}
```
| `reason` | Qachon | Endpoint |
|---|---|---|
| `sold` | qurilma allaqachon sotilgan (`Sold`) | `/order` |
| `reserved` | qurilma boshqa buyurtmaga band qilingan (`Reserved`) | `/order` |
| `not_in_stock` | qurilma skladda yo'q (mavjud emas yoki `InStock` emas) | `/order` |

> Client `conflicts[]` dagi barcode'larni ajratib ko'rsatadi. **All-or-nothing** — hech narsa saqlanmaydi.

---

## 8. Ma'lumotlar lug'ati

| Mobil tushuncha | API maydoni | Izoh |
|---|---|---|
| Quti | `package_barcode`, `isPackage`, `C..` barcode | DevicePackage |
| Dona / qurilma | `barcode` (`02..`), `device_id`, `factory_number` | Device |
| Tovar turi | `item_id` + `item_name` | goods (masalan "3 Фазный MA309P 80A") |
| Sklad | `warehouse_id` | id=1 standart |
| Mijoz | `customer_id` | null bo'lishi mumkin |
| Sotuv statusi | (server qo'yadi) `PROCESSING=2` | mobil o'zgartirmaydi |

---

## 9. Kotlin / Retrofit integratsiya (boshlang'ich sketch)

> Bu faqat namuna — ilova arxitekturasiga moslang.

### 9.1 Auth interceptor + envelope
```kotlin
class AuthInterceptor(private val tokenStore: TokenStore) : Interceptor {
    override fun intercept(chain: Interceptor.Chain): Response {
        val req = chain.request().newBuilder()
            .header("Accept", "application/json")
            .apply { tokenStore.token()?.let { header("Authorization", "Bearer $it") } }
            .build()
        return chain.proceed(req)
    }
}

// Umumiy envelope
data class ApiResponse<T>(val success: Boolean, val data: T?, val message: String?, val code: String?)
```

### 9.2 Retrofit interface
```kotlin
interface SamTradeApi {
    @POST("auth/login")   suspend fun login(@Body body: LoginRequest): Response<ApiResponse<LoginData>>
    @POST("auth/logout")  suspend fun logout(): Response<ApiResponse<MessageData>>
    @GET("auth/me")       suspend fun me(): Response<ApiResponse<UserDto>>

    @GET("warehouses")    suspend fun warehouses(): Response<ApiResponse<List<WarehouseDto>>>
    @GET("goods")         suspend fun goods(): Response<ApiResponse<List<GoodDto>>>
    @GET("customers")     suspend fun customers(@Query("q") q: String? = null): Response<ApiResponse<List<CustomerDto>>>
    @POST("customers")    suspend fun createCustomer(@Body body: CreateCustomerRequest): Response<ApiResponse<CustomerDto>>

    @POST("scan")         suspend fun scan(@Body body: ScanRequest): Response<ApiResponse<ScanResult>>
    @POST("scan/batch")   suspend fun scanBatch(@Body body: BatchScanRequest): Response<ApiResponse<BatchScanData>>

    @POST("receipt")      suspend fun saveReceipt(@Body body: ReceiptRequest): Response<ApiResponse<ReceiptResult>>
    @POST("order")        suspend fun saveOrder(@Body body: OrderRequest): Response<ApiResponse<OrderResult>>
}
```

### 9.3 Scan natijasini handle qilish (5 holat)
```kotlin
// Bitta nullable DTO bilan barcha holatlarni qoplab, keyin sealed'ga map qilish qulay:
data class ScanResult(
    val found: Boolean,
    val isPackage: Boolean,
    val barcode: String,
    val itemId: Int?,            // 1,3,4-holat
    val itemName: String?,       // 1,3,4-holat
    val unitsPerPackage: Int?,   // 1,3,4-holat — tur uchun kutilgan korobka sig'imi (null = korobkasiz)
    val barcodes: List<String>?, // faqat quti (1-holat)
    val amount: Int?,            // faqat quti (1-holat) — REAL son
    val deviceId: Int?,          // faqat 3-holat
    val factoryNumber: String?   // faqat 3-holat
)

sealed interface ScanOutcome {
    data class PackageFound(val itemId: Int, val itemName: String, val unitsPerPackage: Int?, val barcodes: List<String>): ScanOutcome
    data class PackageNotFound(val barcode: String): ScanOutcome
    data class DeviceFound(val deviceId: Int, val itemId: Int, val itemName: String, val barcode: String): ScanOutcome
    data class ModelDetected(val itemId: Int, val itemName: String, val barcode: String): ScanOutcome
    data class Unknown(val barcode: String): ScanOutcome
}

fun ScanResult.toOutcome(): ScanOutcome = when {
    isPackage && found  -> ScanOutcome.PackageFound(itemId!!, itemName!!, unitsPerPackage, barcodes ?: emptyList())
    isPackage           -> ScanOutcome.PackageNotFound(barcode)
    found               -> ScanOutcome.DeviceFound(deviceId!!, itemId!!, itemName!!, barcode)
    itemId != null      -> ScanOutcome.ModelDetected(itemId!!, itemName!!, barcode)
    else                -> ScanOutcome.Unknown(barcode)
}

// Korobka to'liqmi? PackageFound.barcodes.size == unitsPerPackage bo'lsa to'liq; kam bo'lsa "qisman".
```

### 9.4 Request DTO'lari
```kotlin
data class LoginRequest(val username: String, val password: String)
data class ScanRequest(val barcode: String, val mode: String? = null)
data class BatchScanRequest(val barcodes: List<String>, val mode: String? = null)

data class ReceiptRow(val itemId: Int, val amount: Int, val barcodes: List<String> = emptyList())
data class ReceiptRequest(val warehouseId: Int, val packageBarcode: String? = null,
                          val date: String? = null, val rows: List<ReceiptRow>)

data class OrderItem(val itemId: Int, val amount: Int? = null, val barcodes: List<String> = emptyList())
data class OrderRequest(val warehouseId: Int, val customerId: Int? = null,
                        val date: String? = null, val note: String? = null, val items: List<OrderItem>)
```
> JSON kalitlari `snake_case` (`warehouse_id`, `package_barcode`, `item_id`, `customer_id`). Moshi/Gson'da `@Json(name=...)` yoki `@SerializedName(...)` ishlating yoki `LOWER_CASE_WITH_UNDERSCORES` strategiyasi.

---

## 10. End-to-end stsenariy

1. **Login:** `POST /auth/login` → token saqlanadi.
2. **Reference yuklash (kesh):** `GET /warehouses`, `GET /goods`, `GET /customers`.
3. **Skanlash:** har apparat-skan → `POST /scan` (yoki foto → ML Kit → `POST /scan/batch`). Natijani 5-bo'limdagi mantiq bo'yicha kartalarga joylash.
4. **Saqlash:**
   - ПРИХОД → `POST /receipt`.
   - ПРОДАЖА → `POST /order` (mijoz + items, status avtomatik PROCESSING).
5. **Offline:** 201 olinmasa, operatsiya lokal navbatga; tarmoq tiklanганда qayta yuborish.

---

*Hujjat oxiri. API o'zgarsa, shu hujjat yangilansin. Backend manbasi: `Modules/Mobile/` (routes/api.php, Http/Controllers, Services).*
