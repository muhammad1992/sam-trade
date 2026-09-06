# SAM-TRADE Mobil Ilova — Texnik Topshiriq (TZ)
## Android Sklad Ilovasi — ПРИХОД va ПРОДАЖА (Claude Design uchun)

> **Maqsad:** Bu hujjat Claude Design'ga prompt sifatida ishlatiladi. Har ekran, holat, komponent, rang va o'lcham aniq belgilangan. UI matnlari **RUS tilida** (mockuplar bilan mos), qavslarda o'zbekcha izoh.

---

## 1. UMUMIY MA'LUMOT

### 1.1 Maqsad
SAM-TRADE mobil ilovasi — **skan-asosli (scan-first) qoralama (draft) yaratuvchi** vosita. Sklad xodimi qurilmaning apparat lazerli skaneri yordamida barcode'larni o'qiydi va ikki asosiy amalni bajaradi: tovar **qabul qilish (ПРИХОД)** va tovar **sotish (ПРОДАЖА)**. Ilova **murakkab biznes-mantiqni o'z ichiga olmaydi** — narx, valyuta, to'lov kabi narsalar **webda (Laravel/Filament)** yoziladi.

### 1.2 Ikki asosiy oqim
| Oqim | Vazifa | Tema rangi | Natija (web) |
|------|--------|-----------|--------------|
| **ПРИХОД** (qabul) | Sklad tanlash + qutilar/donalar skani + saqlash | Yashil `#22C55E` | `Receipt` + `Device(status=InStock=1)` yaratiladi, sklad qoldig'i **oshadi** |
| **ПРОДАЖА** (sotuv) | Mijoz tanlash + qutilar/donalar skani + sotuv | To'q sariq `#F97316` | `Order(status=PROCESSING=2)` qoralama tushadi, qoldiq **kamayMAYDI**, qurilma status **o'zgarmaydi** |

> Boshqa hech narsa yo'q: omborlararo transfer, hisobotlar, sozlamalar — **ilovada mavjud emas**.

### 1.3 Rollar
Ilovaga **faqat 2 rol** kira oladi:
- **`storekeeper`** (Складщик / Skladchi)
- **`director`** (Директор / Direktor)

Boshqa rollar (`admin`, `operator`, `seller`) login paytida **403 (Доступ запрещён)** oladi.

> **MUHIM:** Ikkala rol ham **bir xil funksiyaga** ega. Rolga qarab ekran yoki tab farqi **YO'Q**. Ikkala rol ham ПРИХОД va ПРОДАЖА tab'lariga to'liq kiradi. Rolga ko'ra tab disable qilish mantig'i **bekor qilingan**.

### 1.4 Web bilan ulanish (asosiy biznes-qoida)
```
┌─────────────┐     ПРОДАЖА (draft)      ┌──────────────────────┐
│  MOBIL      │ ───────────────────────► │  WEB (Filament)      │
│  ilova      │   Order status=          │                      │
│             │   PROCESSING(2)          │  Operator narx,      │
│  (faqat:    │   narx/to'lov YO'Q       │  valyuta, to'lovni   │
│   mijoz +   │   Device status          │  kiritadi →          │
│   qutilar)  │   O'ZGARMAYDI            │  status=COMPLETED(3) │
│             │                          │  qoldiq kamayadi     │
└─────────────┘                          │  Device → Sold       │
                                         └──────────────────────┘
```
- **Mobil = qoralama yaratuvchi.** Narx, valyuta, to'lov, sdacha/qaytim, chegirma, qarz — bularning **hech biri mobil UI'da yo'q**.
- **ПРОДАЖА qoralamasi qurilma statusini O'ZGARTIRMAYDI.** Skanlangan qurilma `InStock(1)` holatida qoladi. `Sold(2)` ga o'tkazish **faqat webda** order `COMPLETED(3)` bo'lganda ro'y beradi (8.2 backend-talab).
- **ПРИХОД** ham webda davom etadi: mobil device/qutilarni qabul qiladi (`Receipt` + `InStock`), `cost` keyin webda to'ldiriladi.

### 1.5 Asosiy stsenariylar
1. **Qabul (ПРИХОД):** Skladchi sklad tanlaydi → qutilarni va "Без коробки" donalarni skanlaydi → СОХРАНИТЬ → web qoldiqni oshiradi.
2. **Sotuv (ПРОДАЖА):** Skladchi mijozni tanlaydi → sotilgan qutilar/donalarni skanlaydi (to'liq yoki qisman quti) → ПРОДАТЬ → web'da PROCESSING qoralama paydo bo'ladi → operator narx/to'lovni yozadi.
3. **Foto skan:** Bir nechta barcode'ni kamera orqali bir vaqtda o'qish (ikkala oqimda ham mavjud).

---

## 2. QURILMA VA TEXNIK CHEKLOVLAR

### 2.1 Ekran
- **Android** qurilma (UROVO kabi sanoat terminali yoki oddiy telefon).
- **Faqat PORTRET** orientatsiya: **360 × 720 dp, 18:9**.
- **Apparat lazerli skaner trigger tugmasi** — asosiy kirish usuli (scan-first).

### 2.2 Glove-friendly o'lchamlar (aniq dp jadvali)
Sklad xodimi qo'lqop bilan ishlaydi — barcha touch-target katta.

| Element | Balandlik | Izoh |
|---------|-----------|------|
| Asosiy tugma (СОХРАНИТЬ / ПРОДАТЬ) | **64 dp** | Eng katta, pastda sticky |
| Oddiy element / dropdown / list item | **56 dp** | Minimal touch-target |
| Barcode chip | **44 dp** | Monospace matn |
| Status panel (yuqori) | **40 dp** | Server/soat/batareya |
| Skan input paneli | **56 dp** | Sticky, har ekranda |
| Touch-target (minimal) | **≥56 dp** | Hamma joyда |

### 2.3 Tipografika o'lchamlari
| Matn | O'lcham | Stil |
|------|---------|------|
| Header (ПРИХОД/ПРОДАЖА) | **20 sp** | Bold |
| Karta nomi (tovar) | **17 sp** | Semibold |
| Tugma matni | **18 sp** | Bold |
| Barcode chip | **14 sp** | **Monospace** |
| Status panel / yordamchi | **13 sp** | Regular |

### 2.4 Scan-first prinsipi
- Skan input paneli **har ekranda STICKY yuqorida**, doimiy indikator: **`● Готов к сканированию`** (skan qilishga tayyor).
- Har skan **optimistik**: natija darhol ekranga qo'shiladi.
- Har skanda **vibro + beep** feedback + qisqa **skan-flash** (yashil/sariq mayoq).
- Apparat skaner **global keydown buffer (200 ms)** orqali ushlanadi (tugmalar ketma-ketligi + Enter).

### 2.5 Offline indikator (sodda)
- Server uzilsa, skanlar/saqlashlar **lokal navbatga** tushadi.
- Status panelda: **`● Сервер`** indikator — yashil (ulandi) / qizil (uzildi) / sariq (sinxronlanmoqda).
- Navbat bo'lsa: **`⟳ В очереди: N`** (navbatda N ta).
- **Murakkab sinxronizatsiya ekrani KERAK EMAS** — oddiy indikator yetarli.

### 2.6 Landscape → Portret moslash (eslatma Claude Design uchun)
> Referens mockup'lar UROVO ToughPad uchun **LANDSCAPE** chizilgan. Real maqsad qurilma — **360×720 dp PORTRET telefon**. Layout portretga qayta moslanadi: kontent yuqoridan pastga **vertikal stack**, o'ng yon paneli yo'q, badge'lar header ostida gorizontal qatorda. Mockupdagi **"UROVO ToughPad" nomi va o'ng yon P1–P8 paneli portret UI'ga KIRITILMAYDI.**

---

## 3. DIZAYN TIZIMI

### 3.1 Ranglar (HEX)
**Asosiy / fon:**
| Token | HEX | Ishlatilishi |
|-------|-----|--------------|
| `bg-base` | `#0F1419` | Asosiy dark fon |
| `bg-surface` | `#1A2129` | Karta foni |
| `bg-elevated` | `#232C36` | Ko'tarilgan element (chip, input) |
| `border` | `#2E3947` | Karta/element chegarasi |
| `text-primary` | `#F1F5F9` | Asosiy matn |
| `text-secondary` | `#94A3B8` | Ikkilamchi matn / hint |

**Tema ranglari:**
| Token | HEX | Oqim |
|-------|-----|------|
| `prihod` (yashil) | `#22C55E` | ПРИХОД header, tugma, ✓ |
| `prihod-dim` | `#16A34A` | ПРИХОД tugma bosilgan |
| `prodaja` (to'q sariq) | `#F97316` | ПРОДАЖА header, tugma |
| `prodaja-dim` | `#EA580C` | ПРОДАЖА tugma bosilgan |

**Status ranglari:**
| Holat | HEX | Belgi |
|-------|-----|-------|
| Tanilgan / ✓ / to'liq | `#22C55E` (yashil) | `✓` |
| Qisman (частично) | `#F97316` (to'q sariq) | `4/6` |
| Tanilmagan (Не распознано) | `#EAB308` (sariq) | `?` |
| O'chirish | `#EF4444` (qizil) | `✕` |
| Quti SN (foto) | `#3B82F6` (ko'k) | `📦` |
| O'chirilgan chip (qisman quti) | `#94A3B8` (kulrang, faqat chegara) | (✓ yo'q) |

> **Kontrast eslatma:** To'q sariq tugmada (`#F97316`) matn **to'q** bo'lishi kerak — `#0F1419` (qora) yoki to'q jigarrang, oq emas. Yashil tugmada matn oq/qora — kontrast ≥4.5:1 bo'lsin.

### 3.2 Oraliqlar (spacing)
- Ekran chetlari: **16 dp** padding.
- Kartalar orasi: **12 dp** gap (margin emas, gap utility).
- Chip orasi: **8 dp** gap.
- Karta ichki padding: **12 dp**.

### 3.3 Asosiy komponentlar
| Komponent | Tavsif |
|-----------|--------|
| **Quti kartasi** (`bg-surface`, radius 12dp) | Kub ikona + tovar nomi (17sp) + SN qatori (monospace, ko'k) + `X/Y` pill + ✕ + chevron; ochilganda barcode chip grid |
| **Barcode chip** (44dp, radius 8dp) | Monospace 14sp; tanlangan = `✓` yashil + to'liq fon, o'chirilgan = ✓siz + kulrang faqat-chegara fon; bosilsa toggle (qo'shish/olib tashlash) |
| **Katta tugma** (64dp, radius 12dp) | Tema rangda, bold 18sp matn, chap ✓ ikona |
| **Badge** (header) | `📦 N` (qutilar), `N шт` (donalar) — yumaloq, `bg-elevated`, **passiv ko'rsatkich (bosilmaydi)** |
| **Pill** (`X/Y`) | Quti to'liqligi: to'liq=yashil, qisman=to'q sariq |
| **Dropdown** (56dp) | Sklad tanlash — `bg-elevated`, chevron ▾ |
| **Modal / bottom-sheet** | Mijoz/sklad tanlash — pastdan ko'tariladi, qidiruv + ro'yxat |
| **Toast** | Skan/xato/saqlash xabari — yuqorida 2-3s, tema rangli chiziq |
| **Skan-flash** | Skan paytida ekran cheti 150ms mayoq: yashil=tanildi, sariq=noma'lum |

> **Badge interaktivligi:** Barcha header badge'lari (`📦 N`, `N шт`, foto-skandagi `✓ N уст.` / `📦 N` / `? N`) — **PASSIV hisoblagich**, bosilmaydi, hech qanday navigatsiya/filtr yo'q. Faqat ko'rsatkich.

---

## 4. NAVIGATSIYA

### 4.1 Pastki tab nav (Bottom Navigation, 56dp)
```
┌────────────┬────────────┬────────────┬────────────┐
│  Приход    │  Продажа   │  Замена    │  Профиль   │
└────────────┴────────────┴────────────┴────────────┘
```
- **4 ta tab:** Приход / Продажа / Замена / Профиль. Профиль oxirgi o'rinda qoladi.
- Uchala hujjat oqimi (`Приход`, `Продажа`, `Замена`) — ikkala rol uchun ham faol; rolga qarab o'chirilmaydi.
- Faol tab tema rangida: Приход — yashil `#22C55E`, Продажа — to'q sariq `#F97316`, Замена — binafsha `#7C3AED`, Профиль — ko'k `#3B82F6`. Faol bo'lmagan tab kulrang `#94A3B8`.
- Ikonkalar Lucide: `Import`, `ShoppingCart`, `ArrowLeftRight`, `User`; tab matni **12sp**, to'rtta teng kenglikdagi ustun.
- **Профиль** — foydalanuvchi, global sklad tanlovi va chiqish amali. Chiqish Профиль ichidagi tasdiqlash orqali bajariladi.
- Профиль sklad izohi: `Выбранный склад применяется к приходу, продаже и замене модуля.`
- Quyidagi eski ekran chizmalarining pastki paneli ham shu to'rtta tabdan foydalanadi. Замена ekrani — §5.8.

### 4.2 Status panel (40dp, eng yuqorida, har ekranda)
```
┌─────────────────────────────────────────────┐
│ ● Сервер   14:32              🔋 87%         │
└─────────────────────────────────────────────┘
```
- **`● Сервер`** — yashil/qizil/sariq (offline holatda `⟳ В очереди: N` qo'shiladi).
- Soat (HH:MM), batareya (%).
- **Login ekranida:** status panel ko'rsatiladi, lekin **`● Сервер` indikatori faqat login muvaffaqiyatidan keyin** (token olingach) faollashadi. Login oldidan token yo'q — panelda faqat soat + batareya ko'rinadi, `● Сервер` neytral kulrang `#94A3B8` ("noma'lum") holatda turadi. Server holati birinchi muvaffaqiyatli so'rovdan keyin aniqlanadi.

---

## 5. EKRANLAR

### 5.1 Login ekrani

**Maqsad:** Faqat `storekeeper`/`director` rollarni token-asosli kiritish.

```
┌─────────────────────────────────────────────┐
│   14:32                        🔋 87%        │  ← status panel 40dp (● Сервер neytral)
├─────────────────────────────────────────────┤
│                                             │
│              [ SAM-TRADE ]                  │  ← logo
│           Складское приложение              │  (Sklad ilovasi)
│                                             │
│   ┌─────────────────────────────────────┐   │
│   │ Логин (Login)                       │   │  ← input 56dp (= User.username)
│   └─────────────────────────────────────┘   │
│   ┌─────────────────────────────────────┐   │
│   │ Пароль (Parol)            👁         │   │  ← input 56dp
│   └─────────────────────────────────────┘   │
│                                             │
│   ┌─────────────────────────────────────┐   │
│   │          ВОЙТИ (Kirish)             │   │  ← tugma 64dp, ko'k/neutral
│   └─────────────────────────────────────┘   │
│                                             │
│   [xato holatida: qizil banner]             │
│   ⚠ Доступ запрещён для вашей роли          │
│   (Sizning rolingiz uchun ruxsat yo'q)      │
└─────────────────────────────────────────────┘
```

**Login maydoni:** `Логин` input — bu **`User.username`** maydoni (email EMAS). Mobil auth username + password orqali tekshiriladi (Filament panel email bilan kiradi, mobil esa **faqat username** bilan).

**Holatlar:**
| Holat | UI |
|-------|-----|
| Bo'sh | Inputlar bo'sh, ВОЙТИ tugmasi yoqilgan, `● Сервер` neytral |
| Yuklanmoqda | Tugmada spinner, "Вход..." |
| Noto'g'ri login/parol | Qizil banner: `⚠ Неверный логин или пароль` (login/parol xato) |
| **Ruxsatsiz rol (403)** | Qizil banner: `⚠ Доступ запрещён для вашей роли` |
| Server uzilgan | Sariq banner: `⚠ Нет связи с сервером` |

> Login muvaffaqiyatli → token saqlanadi → `● Сервер` faollashadi (yashil) → ПРИХОД ekraniga o'tadi.

---

### 5.2 ПРИХОД ekrani (YASHIL tema)

**Maqsad:** Sklad tanlash + qutilar/donalar skani + saqlash. **NARX YO'Q.**

```
┌─────────────────────────────────────────────┐
│ ● Сервер   14:32              🔋 87%         │  ← status 40dp
├─────────────────────────────────────────────┤
│ ● ПРИХОД          [Склад ▾]                 │  ← header 20sp yashil + sklad dropdown 56dp
│                                             │
│  📷 Фото скан      📦 1      7 шт            │  ← foto tugma (yashil) + badge'lar (passiv)
├─────────────────────────────────────────────┤
│ ● Готов к сканированию          ┌────────┐  │  ← STICKY scan bar 56dp
│   (Skanga tayyor)               │ скан.. │  │     (qo'lda input ham)
├─────────────────────────────────────────────┤
│ ┌─────────────────────────────────────────┐ │
│ │ 🧊 3 фазный МА309Р 80А      [6/6] ✕  ⌄ │ │  ← quti kartasi
│ │ 📦 C13A01610006827                      │ │  ← SN ko'k monospace
│ ├─────────────────────────────────────────┤ │
│ │ ✓023250110125  ✓023250110126           │ │  ← barcode chip grid (44dp)
│ │ ✓023250110127  ✓023250110128           │ │
│ │ ✓023250110129  ✓023250110134           │ │
│ │ Нажмите на штрих-код чтобы добавить/    │ │  ← hint 13sp secondary
│ │ убрать                                  │ │
│ └─────────────────────────────────────────┘ │
│ ┌─────────────────────────────────────────┐ │
│ │ ⚡ Без коробки               1 шт        │ │  ← "Bez korobki" kartasi
│ │   1 фазный МА110Р                       │ │  ← sub-guruh nomi
│ │   ✓023250120001                         │ │  ← chip
│ └─────────────────────────────────────────┘ │
│                                             │
├─────────────────────────────────────────────┤
│ ┌─────────────────────────────────────────┐ │
│ │  ✓ СОХРАНИТЬ — 📦 1 кор. + 7 шт         │ │  ← YASHIL tugma 64dp (sticky)
│ └─────────────────────────────────────────┘ │
├─────────────────────────────────────────────┤
│  📥 Приход●   💰 Продажа    ⏻ Выход         │  ← bottom nav
└─────────────────────────────────────────────┘
```

**Elementlar:**
- **Sklad dropdown** (56dp): `Склад ▾` — bosilsa sklad tanlash modali (5.6). Default: `Склад` (MainId=1).
- **`📷 Фото скан`** tugma (yashil chegara) → foto-skan ekrani (5.5).
- **Badge'lar:** `📦 1` (qutilar soni), `7 шт` (jami donalar) — **passiv hisoblagich, bosilmaydi**.
- **Scan bar** (sticky): `● Готов к сканированию` + qo'lda kiritish maydoni.
- **Quti kartasi:** kub ikona + nom (17sp) + SN (ko'k monospace) + `[X/Y]` pill + ✕ (qizil) + chevron (ochish/yopish). Ochilganda barcode chip grid.
- **"⚡ Без коробки" kartasi:** quti SN'siz donalar; sub-guruhlar tovar nomi bo'yicha (`1 фазный МА110Р`, ...).
- **СОХРАНИТЬ tugma** (64dp yashil): `✓ СОХРАНИТЬ — 📦 N кор. + N шт`.

**Holatlar:**
| Holat | UI |
|-------|-----|
| **Bo'sh** | Kartalar yo'q, markazda: `Сканируйте штрих-коды` (barcode skanlang) + ikona. Tugma disabled (kulrang). |
| **To'la** | Yuqoridagi misol. Tugma yoqilgan. |
| **Saqlanmoqda** | Tugmada spinner: `Сохранение...` |
| **Saqlandi** | Yashil toast: `✓ Приход сохранён` (qabul saqlandi), ro'yxat tozalanadi. |
| **Xato (server)** | Qizil toast + navbatga qo'shiladi: `⚠ Сохранено в очередь` (navbatga saqlandi). |

**Skan o'zaro ta'siri:**
- Quti barcode (`C..`) → yangi quti kartasi paydo bo'ladi, barcha donalari bilan (`6/6`).
- Device barcode (`02..`) → mos quti yo'q bo'lsa "Без коробки"ga tushadi, `detectModelId` orqali tovar aniqlanadi.
- Dublikat → toast: `Уже отсканировано` (allaqachon skanlandi), vibro.
- Chip bosilsa → o'sha dona qo'shiladi/olib tashlanadi (`6/6` → `5/6`).

---

### 5.3 ПРОДАЖА ekrani (TO'Q SARIQ tema)

**Maqsad:** Mijoz + qutilar/donalar skani + sotuv. **NARX/TO'LOV/СДАЧА/ДОЛГ UMUMAN YO'Q.**

```
┌─────────────────────────────────────────────┐
│ ● Сервер   14:32              🔋 87%         │
├─────────────────────────────────────────────┤
│ ● ПРОДАЖА                                   │  ← header 20sp to'q sariq
│ 👤 ООО СветТехно           [Склад ▾]        │  ← mijoz qatori (bosilsa modal) + sklad
│                                             │
│  📷 Фото скан      📦 2      13 шт           │  ← (badge'lar passiv)
├─────────────────────────────────────────────┤
│ ● Готов к сканированию          ┌────────┐  │  ← STICKY scan bar
│                                 │ скан.. │  │
├─────────────────────────────────────────────┤
│ ┌─────────────────────────────────────────┐ │
│ │ 🧊 3 фазный МА309Р 80А      [6/6] ✕  ⌄ │ │  ← to'liq quti
│ │ 📦 C13A01610006827                      │ │
│ ├─────────────────────────────────────────┤ │
│ │ ✓023250110125 ... ✓023250110134         │ │
│ └─────────────────────────────────────────┘ │
│ ┌─────────────────────────────────────────┐ │
│ │ 🧊 3 фазный МА309Р 80А  [частично 4/6]✕⌄│ │  ← QISMAN quti (to'q sariq badge)
│ │ 📦 C13A01610006835                      │ │     ochilganda chip holati 6.7-bo'limда
│ ├─────────────────────────────────────────┤ │
│ │ ✓023250110140  ✓023250110141           │ │  ← tanlangan: yashil ✓ + to'liq fon
│ │ ✓023250110142  ✓023250110143           │ │
│ │  023250110144   023250110145           │ │  ← o'chirilgan: ✓siz, kulrang chegara
│ └─────────────────────────────────────────┘ │
│ ┌─────────────────────────────────────────┐ │
│ │ ⚡ Без коробки               3 шт        │ │
│ │   1 фазный МА110Р                       │ │
│ │   ✓023250120001  ✓023250120002          │ │
│ │   Автомат 63А                           │ │
│ │   ✓023250130055                         │ │
│ └─────────────────────────────────────────┘ │
│                                             │
├─────────────────────────────────────────────┤
│ ┌─────────────────────────────────────────┐ │
│ │  ✓ ПРОДАТЬ — 📦 2 кор. + 13 шт          │ │  ← TO'Q SARIQ tugma 64dp
│ └─────────────────────────────────────────┘ │     (matn TO'Q rangda)
├─────────────────────────────────────────────┤
│  📥 Приход   💰 Продажа●   ⏻ Выход          │
└─────────────────────────────────────────────┘
```

**Elementlar:**
- **Mijoz qatori** (`👤 ООО СветТехно`, 56dp) → bosilsa mijoz tanlash modali (5.4).
- **Sklad dropdown** + **`📷 Фото скан`** + badge'lar — ПРИХОД bilan bir xil (badge'lar passiv).
- **Quti kartasi (to'liq):** `[6/6]` yashil pill.
- **Quti kartasi (qisman):** `[частично 4/6]` to'q sariq badge — chip o'chirilganda paydo bo'ladi. Ochilganda chip holati 6.7-bo'limга qarang.
- **"⚡ Без коробки":** sub-guruhlar bo'yicha donalar.
- **ПРОДАТЬ tugma** (64dp to'q sariq, matn to'q): `✓ ПРОДАТЬ — 📦 N кор. + N шт`.

> **DIQQAT:** Bu ekranda narx, valyuta, to'lov, sdacha, chegirma, qarz **UMUMAN YO'Q**. Footer faqat qutilar+donalar sonini ko'rsatadi.

**Holatlar:**
| Holat | UI |
|-------|-----|
| **Mijoz tanlanmagan** | `👤 Выберите клиента` (mijoz tanlang). Sotuv mumkin: "Без клиента" (mijozsiz) ruxsat etiladi — *qarang biznes-eslatma quyida.* |
| **Bo'sh ro'yxat** | Markazda `Сканируйте товары` (tovarlarni skanlang). ПРОДАТЬ disabled. |
| **To'liq + qisman** | Yuqoridagi misol. |
| **Sotilmoqda** | Tugmada spinner: `Продажа...` |
| **Sotildi** | To'q sariq toast: `✓ Продажа отправлена` (sotuv yuborildi → web PROCESSING), ro'yxat tozalanadi. |
| **Xato (server)** | Navbatga: `⚠ Отправлено в очередь`. |

> **Biznes-eslatma (qaror egasini aniqlash kerak):** Mobil "Без клиента" (mijozsiz) qoralama yaratishga ruxsat beradi va backend `customer_id`ni nullable qabul qiladi. Agar biznes **mijozsiz sotuvni xohlamasa**, "Без клиента" variantini olib tashlab, mijozni majburiy qilish kerak. Hozirgi qaror: **mijozsiz qoralama ruxsat etiladi, ammo webda operator mijozni biriktirishi talab qilinadi** (PROCESSING qoralama mijozsiz holatda webda yakunlanmasligi kerak). Bu qaror biznes tomonidan tasdiqlanishi shart.

**Skan o'zaro ta'siri:**
- To'liq quti skani → `[6/6]` yashil.
- Chip o'chirish → `[4/6]` → badge `частично` (to'q sariq), o'chirilgan chip kulrang chegarali (6.7).
- Dublikat / noma'lum → toast.

> **API eslatma:** Mobil sotuv `customer_id` (nullable), `warehouse_id`, `items[]={item_id, amount, barcodes}`, `status=PROCESSING(2)` yuboradi. **Narx/to'lov/chegirma/valyuta/sdacha YUBORILMAYDI.** Stok kamayMAYDI va qurilma status `Sold`ga **o'tmaydi** — bu faqat web'da `COMPLETED(3)` bo'lganda ro'y beradi (8.2).

---

### 5.4 Mijoz tanlash modali (bottom-sheet)

**Maqsad:** Mijozni qidirish/tanlash, "Без клиента" varianti, yangi mijoz qo'shish.

```
┌─────────────────────────────────────────────┐
│ ▁▁▁▁▁▁ (drag handle)                        │
│ Выберите клиента                      ✕     │  ← sarlavha
│ ┌─────────────────────────────────────────┐ │
│ │ 🔍 Поиск по имени или телефону...        │ │  ← qidiruv 56dp
│ └─────────────────────────────────────────┘ │
│ ┌─────────────────────────────────────────┐ │
│ │  — Без клиента — (Mijozsiz)             │ │  ← maxsus variant
│ └─────────────────────────────────────────┘ │
│ ┌─────────────────────────────────────────┐ │
│ │ (Э) ООО "ЭнергоПром"                    │ │  ← avatar + nom
│ │     +998 90 123 45 67                   │ │  ← telefon 13sp
│ ├─────────────────────────────────────────┤ │
│ │ (А) ИП Алиев Р.Т.                       │ │
│ │     +998 91 234 56 78                   │ │
│ ├─────────────────────────────────────────┤ │
│ │ (С) ООО "СветТехно"              ✓      │ │  ← TANLANGAN (to'q sariq highlight)
│ │     +998 93 345 67 89                   │ │
│ ├─────────────────────────────────────────┤ │
│ │ (Г) АО "ГорЭлектроСеть"                 │ │
│ │     +998 95 456 78 90                   │ │
│ │            ⋮ (scroll)                    │ │
│ └─────────────────────────────────────────┘ │
│ ┌─────────────────────────────────────────┐ │
│ │  ＋ Новый клиент (Yangi mijoz)          │ │  ← qo'shish tugma 56dp
│ └─────────────────────────────────────────┘ │
└─────────────────────────────────────────────┘
```

**Elementlar:**
- Qidiruv (debounce 300ms) — nom yoki telefon bo'yicha (`?q=`).
- `— Без клиента —` har doim birinchi.
- Har mijoz: rang-kodli **avatar** (bosh harf) + nom (17sp) + telefon (13sp secondary).
- **Tanlangan** — to'q sariq highlight + `✓`.
- **`＋ Новый клиент`** → kichik forma (faqat **nom** majburiy, telefon ixtiyoriy).

**Avatar rang qoidasi (deterministik):** Avatar foni **sobit 8-rangli palitra**dan tanlanadi. Rang mijoz `id` (yoki id yo'q bo'lsa nom) bo'yicha deterministik hash orqali aniqlanadi (`palitra[id % 8]`) — shunda **bir xil mijoz har doim bir xil rang**ga ega bo'ladi. Tavsiya palitra (dark fon uchun to'yingan): `#3B82F6` (ko'k), `#22C55E` (yashil), `#F97316` (to'q sariq), `#A855F7` (binafsha), `#EC4899` (pushti), `#14B8A6` (turkuaz), `#EAB308` (sariq), `#EF4444` (qizil). Avatar ichida — **nomning birinchi harfi** (oq, bold).

**Yangi mijoz forma (sodda):**
```
┌─────────────────────────────────────────────┐
│ Новый клиент                          ✕     │
│ ┌─────────────────────────────────────────┐ │
│ │ Имя / Название * (Nom)                  │ │  ← majburiy
│ └─────────────────────────────────────────┘ │
│ ┌─────────────────────────────────────────┐ │
│ │ Телефон (Telefon)                       │ │  ← ixtiyoriy
│ └─────────────────────────────────────────┘ │
│ ┌─────────────────────────────────────────┐ │
│ │         СОХРАНИТЬ (Saqlash)             │ │  ← 64dp to'q sariq
│ └─────────────────────────────────────────┘ │
└─────────────────────────────────────────────┘
```

**Holatlar:** bo'sh qidiruv natijasi → `Клиент не найден` (mijoz topilmadi) + `＋ Новый клиент` taklif.

---

### 5.5 СКАНИРОВАНИЕ ПО ФОТО (foto-skan ekrani)

**Maqsad:** Bir nechta barcode'ni kamera orqali bir vaqtda o'qish.

```
┌─────────────────────────────────────────────┐
│ ← СКАНИРОВАНИЕ ПО ФОТО                       │  ← header + orqaga
│   ✓ 6 уст.    📦 1    ? 1                    │  ← natija badge'lar (passiv)
├─────────────────────────────────────────────┤
│ ┌─────────────────────────────────────────┐ │
│ │                                         │ │
│ │   [KAIFA — МА309Р]                      │ │  ← guruh nomi
│ │   ┌────────┐ ┌────────┐ ┌────────┐      │ │
│ │   │023250  │ │023250  │ │023250  │      │ │  ← YASHIL ramka (tanilgan)
│ │   │110125 ✓│ │110126 ✓│ │110127 ✓│      │ │
│ │   └────────┘ └────────┘ └────────┘      │ │  ← KAMERA hudud (320dp)
│ │   ┌────────┐ ┌────────┐ ┌────────┐      │ │
│ │   │110128 ✓│ │110134 ✓│ │📦C13A.. │      │ │  ← oxirgisi KO'K (quti SN)
│ │   └────────┘ └────────┘ └────────┘      │ │
│ │   ┌────────┐                            │ │
│ │   │Не распо│                            │ │  ← SARIQ ramka (tanilmagan)
│ │   │знано ? │                            │ │
│ │   └────────┘                            │ │
│ └─────────────────────────────────────────┘ │
├─────────────────────────────────────────────┤
│ Результаты (Natijalar):                     │
│ ┌─────────────────────────────────────────┐ │
│ │ Устройство — МА309Р               ✓  ✕ │ │  ← har qurilma + o'chirish
│ │ 023250110125                            │ │
│ ├─────────────────────────────────────────┤ │
│ │ Коробка SN C13A01610006827        📦  ✕ │ │  ← quti SN (ko'k) + o'chirish
│ ├─────────────────────────────────────────┤ │
│ │ ⚠ Не распознано                   ?  ✕ │ │  ← tanilmagan (qo'shishga KIRMAYDI)
│ │   ⋮ (scroll)                            │ │
│ └─────────────────────────────────────────┘ │
├─────────────────────────────────────────────┤
│ ┌─────────────────────────────────────────┐ │
│ │ ✓ 📦 1 кор. + 6 уст. — добавить         │ │  ← TO'Q SARIQ tugma 64dp
│ └─────────────────────────────────────────┘ │     (qo'shish)
└─────────────────────────────────────────────┘
```

**Ramka ranglari:**
| Ramka | Rang | Ma'no |
|-------|------|-------|
| Yashil | `#22C55E` | Tanilgan qurilma (`02..`) + `✓` |
| Ko'k | `#3B82F6` | Quti SN (`C..`) + `📦` |
| Sariq | `#EAB308` | Tanilmagan (`Не распознано`) + `?` |

**Header badge'lar:** `✓ N уст.` (qurilmalar), `📦 N` (qutilar), `? N` (tanilmaganlar) — **passiv hisoblagich, bosilmaydi**.

**Результаты ro'yxati (tahrirlash):**
- Har element o'ng tomonida **`✕` o'chirish tugmasi** (yoki swipe-to-delete) — noto'g'ri tanilgan elementni olib tashlash uchun.
- **`Не распознано`** elementlar — `— добавить` bosilganda asosiy ekranga **KIRITILMAYDI** (faqat tanilgan qurilma + quti SN qo'shiladi). Ular ro'yxatda ogohlantirish sifatida ko'rinadi va foydalanuvchi ularni `✕` bilan o'chirishi mumkin.
- `— добавить` tugmasidagi hisob (`✓ 📦 N кор. + N уст.`) faqat **tanilgan** elementlarni sanaydi.

**Holatlar:**
| Holat | UI |
|-------|-----|
| Foto olinmoqda | Kamera jonli ko'rinishi + `Наведите на штрих-коды` (barcode'larga qarating) |
| Tahlil qilinmoqda | Overlay spinner: `Распознавание...` (aniqlanmoqda) |
| Topildi | Ramkalar + Результаты ro'yxati |
| **Hech narsa topilmadi** | `Штрих-коды не распознаны` (barcode aniqlanmadi) + `Повторить` (qayta) tugma |
| Qo'shish | `— добавить` bosilsa → asosiy ekranga (ПРИХОД/ПРОДАЖА) qaytadi, **faqat tanilgan** natijalar qo'shiladi |

---

### 5.6 Sklad tanlash modali / dropdown

**Maqsad:** Faol skladni tanlash.

```
┌─────────────────────────────────────────────┐
│ ▁▁▁▁▁▁                                      │
│ Выберите склад (Sklad tanlang)        ✕     │
│ ┌─────────────────────────────────────────┐ │
│ │ 🏬 Склад                          ✓     │ │  ← id=1 (tanlangan highlight)
│ ├─────────────────────────────────────────┤ │
│ │ 🏢 Офис                                 │ │  ← id=2
│ └─────────────────────────────────────────┘ │
└─────────────────────────────────────────────┘
```
- Ro'yxat (`{id, name}`): `Склад` (id=1), `Офис` (id=2).
- Tanlangan — tema rangli highlight + `✓`.
- Tanlash → modal yopiladi, header dropdown yangilanadi.

> **Default:** `Склад` (MainId=1) avtomatik tanlangan.

---

### 5.7 Yordamchi ekranlar / holatlar

**A) Qo'lda barcode kiritish**
Scan bar ichidagi input — apparat skaner ishlamasa, qo'lda kiritib Enter bilan skan qilinadi. Bir xil mantiq (`scanBarcode`).

**B) Noma'lum barcode kartasi (Выберите товар)**
Backend `found:false` qaytarsa **va** `detectModelId` tovar topa olmasa, ro'yxat **tepasida alohida "kutilayotgan" sariq-chegarali karta** sifatida ko'rinadi (Без коробки ichida EMAS):
```
┌─────────────────────────────────────────────┐
│ ⚠ 023250999999                          ✕  │  ← sariq chegara, ro'yxat TEPASIDA
│ Не распознано (Aniqlanmadi)                 │
│ ┌─────────────────────────────────────────┐ │
│ │ Выберите товар ▾ (Tovar tanlang)        │ │  ← tovar dropdown (goods)
│ └─────────────────────────────────────────┘ │
└─────────────────────────────────────────────┘
```
- Tovar tanlanmaguncha karta **ro'yxat tepasida** "kutilayotgan" holatda turadi.
- Foydalanuvchi qo'lda tovar tanlagach → karta **"Без коробки"ga ko'chadi** (tanlangan tovar sub-guruhiga).

**C) Offline / sync indikator (sodda)**
- Status panelda `● Сервер` qizil + `⟳ В очереди: N`.
- Server tiklanganda avtomatik yuboradi, `N` kamayadi, oxirida yashil.

**D) Выход tasdiqlash**
```
┌─────────────────────────────────────────────┐
│ Выйти из приложения? (Ilovadan chiqasizmi?) │
│ Несохранённые данные будут потеряны.        │  ← (saqlanmagan ma'lumotlar yo'qoladi)
│   ┌──────────────┐  ┌──────────────────┐    │
│   │   Отмена     │  │     Выйти        │    │  ← Отmena (bekor) / Выйти (chiqish, qizil)
│   └──────────────┘  └──────────────────┘    │
└─────────────────────────────────────────────┘
```

---

### 5.8 ЗАМЕНА ekrani (BINAFSHA tema)

**Maqsad:** Skladdagi (`InStock`, `status=1`) Устройство'ning aloqa modulini almashtirib, uni boshqa Товар'ga o'tkazadigan **Замена модуля** hujjatini tuzish. Bitta hujjatda bitta yangi modul: `PLC`, `RF` yoki `GPRS`. Qurilma statusi o'zgarmaydi; server eski Товар qoldig'ini yangi Товар'ga ko'chiradi.

> Zamena uchun ushbu bo'limning qoidalari amal qiladi: boshqa oqimlar uchun yozilgan foto-skan, optimistik qo'shish, qisman quti va offline navbat Zamena'da qo'llanmaydi. Amaldagi API kontrakti — [mobile-api-guide.md §4.6](mobile-api-guide.md#46-замена-модуля--bearer).

```
┌─────────────────────────────────────────────┐
│ ● ЗАМЕНА                       [Склад ▾]   │
│ [    PLC    ] [    RF    ] [    GPRS    ]   │
│ 📦 2     15 шт                  ⌨ Ручной   │
│ ● Готов к сканированию                ↵    │
│ ─────────────────────────────────────────── │
│ 📦 C13A0161000682                     🗑 ⌄ │
│ 1-Фазный MA110U-GPRS → 1-Фазный MA110U-PLC  │
│ На складе: 9 шт · Продано: 1               │
│                                             │
│ Без коробки                                │
│ MA110U-GPRS → MA110U-PLC                    │
│ [ 021259110200 × ]                          │
│ ─────────────────────────────────────────── │
│      ЗАМЕНИТЬ — 2 кор. + 15 шт             │
│ Приход  │  Продажа  │  Замена  │  Профиль  │
└─────────────────────────────────────────────┘
```

**Tuzilma va boshqaruv:**
- Header: `● ЗАМЕНА` + global tanlangan sklad dropdown'i. Sklad qiymati Приход, Продажа va Профиль bilan umumiy; alohida Zamena skladi yo'q.
- Tema: `zamena = #7C3AED`, `zamena-dim = #6D28D9`; faol binafsha tugmada och matn (`text-primary = #F1F5F9`).
- `PLC | RF | GPRS` segmenti — uchta teng kenglikdagi **44dp** tugma. Dastlab hech biri tanlanmagan; **skanerlashdan oldin** modul tanlanadi.
- Ro'yxat bo'sh bo'lmasa segment **qulflanadi**: kulrang ko'rinish, bosilganda `Очистите список, чтобы сменить модуль` toast'i. Oxirgi korobka/dona o'chirilgach tanlov ochiladi.
- Badge'lar: `📦 N` — korobkalar soni; `M шт` — korobkalardagi skladdagi donalar va korobkasiz donalarning **jami**. Badge'lar passiv.
- Yagona asbob — `Ручной`; bosilganda mavjud `ScanBar` ochiladi/yopiladi. Asosiy kiritish usuli apparat skaner broadcast'i, qo'lda kiritish ham shu skan oqimiga boradi.
- **Фото скан va Scandit yo'q. Sana tanlash yo'q** — server bugungi sanani qo'yadi.
- Ro'yxat `LazyColumn` ichida. Pastda **44dp** sticky `ЗАМЕНИТЬ — N кор. + M шт` tugmasi va §4.1 dagi `BottomNavBar`.
- Tasdiqlash, o'chirish yoki sklad oynasi ochiq paytda apparat skani yangi qator qo'shmaydi. Saqlash paytida ro'yxatga dona qo'shish/o'chirish to'xtatiladi.

**Butun korobka va korobkasiz donalar:**
- `POST /module-replacement/scan` ga `{barcode, new_module}` yuboriladi. **Server tasdiqlagan** (`found=true`, `can_replace=true`) natijagina ro'yxatga kiradi.
- Korobka skani butun korobkani qo'shadi. Korobkadagi dona skanlansa server `expanded_from` bilan o'sha **butun korobkani** qaytaradi.
- Hujjatga korobkadagi **barcha `status=1` donalar** kiradi yoki korobka umuman kirmaydi. Dona-dona tanlash, ✓ va qisman korobka yo'q. Sotilgan/band donalar o'tmaydi, soni faqat ma'lumot sifatida ko'rinadi.
- Quti kartasi: `📦 barcode`, butun korobkani o'chirish uchun 🗑, `from → to`, `На складе: 9 шт · Продано: 1 · Резерв: N`; nol bo'lgan sonlar yashiriladi.
- Karta ochilganda faqat hujjatga kiradigan barcode'lar `ChipGrid`da ko'rinadi: **faqat ko'rish**, ✓, × va tanlash amali yo'q.
- Korobkasiz donalar bitta `Без коробки` kartasida eski/yangi Товар juftligi bo'yicha `from → to` guruhlanadi. Barcode chip'ida × bor; bittalab o'chiriladi, ✓ yo'q.
- 🗑/× bosilganda tasdiqlash: `Удалить коробку?` yoki `Удалить штрих-код?`, `Удалить` / `Отмена`.
- Korobka, ichidagi skladdagi dona yoki korobkasiz dona qayta skanlansa qo'shilmaydi: `Уже отсканировано` + to'q sariq skan-flash.

**Bo'sh va bloklangan holatlar:**

| Holat | UI |
|---|---|
| Modul tanlanmagan, ro'yxat bo'sh | `Выберите модуль`; asosiy tugma o'chiq |
| Modul tanlangan, ro'yxat bo'sh | `Сканируйте коробки или устройства`; asosiy tugma o'chiq |
| Modul tanlanmasdan skan | `Сначала выберите модуль` + qizil skan-flash; so'rov yuborilmaydi |
| `found=false` yoki `can_replace=false` | Qator qo'shilmaydi; quyidagi sabab toast'i + qizil skan-flash |
| Skan muvaffaqiyatli | Korobka/dona qo'shiladi + yashil skan-flash |

Skan bloklari va saqlash konfliktlari **bitta** sabablar lug'atidan foydalanadi:

| Sabab | Ruscha matn |
|---|---|
| `not_found` / `found=false` | Не найдено |
| `not_in_stock` | Нет на складе |
| `sold` | Продано |
| `reserved` | Зарезервировано |
| `package_reserved` | В коробке есть зарезервированные |
| `same_module` | Модуль уже такой же |
| `unknown_model` | Товар не в карте модулей |
| `no_target` | Нет целевого товара |
| `partial_package` | Не все устройства коробки в документе |
| `before_receipt` | Дата раньше прихода |
| `already_in_stock` | Уже на складе |

**Tasdiqlash va saqlash:**
- Asosiy tugma kamida bitta dona bo'lsa va saqlash ketmayotgan bo'lsa faol. Bosilganda `Замена модуля → PLC` sarlavhali tasdiqlash oynasi ochiladi.
- Oynada sklad nomi, eski/yangi Товар juftligi bo'yicha jamlanma (`MA110U-GPRS → MA110U-PLC — 12 шт (1 кор.)`), jami (`2 кор. · 15 шт`) va ixtiyoriy `Примечание` maydoni ko'rsatiladi.
- Tugmalar: `ОТМЕНА` / `ЗАМЕНИТЬ`. Tasdiqlash `POST /module-replacement` ga `warehouse_id`, `new_module`, ixtiyoriy `note` va `rows` yuboradi. Har korobka qatorida `package_barcode` va barcha skladdagi `barcodes`; korobkasiz guruh qatorida faqat `barcodes`.
- **201:** `Замена сохранена: N шт` toast'i; ro'yxat va konfliktlar tozalanadi, tanlangan **modul qoladi**.
- **422 `REPLACEMENT_CONFLICT`:** ro'yxat saqlanadi; `conflicts` dagi korobka yoki uning donasi kartada qizil chegara + ⚠ bilan belgilanadi. ⚠ bosilganda ruscha sabab ko'rinadi. Korobkasiz muammoli barcode ham sabab bilan belgilanadi.
- **Aloqa yo'q:** `● Сервер` qizil, `Нет связи с сервером` toast'i; ro'yxat qoladi. **Offline navbat va avtomatik qayta yuborish yo'q** — foydalanuvchi aloqa tiklangach saqlashni qayta boshlaydi.
- Sessiya (`module`, `boxes`, `loose`) diskka `session_ZAMENA` kaliti bilan saqlanadi. Ilova o'ldirilsa/qayta ochilsa ro'yxat va modul tiklanadi; muvaffaqiyatli saqlashdan keyingi bo'sh ro'yxatda ham modul tanlovi saqlanadi.
- Продажа bilan moslik: `POST /order` javobidagi `regrouped` bo'sh bo'lmasa, `Товар уточнён по складу: N шт` toast'i ko'rsatiladi.

---

## 6. SKAN WORKFLOW

### 6.1 Apparat trigger + indikator
- Apparat skaner trigger bosilganda barcode kelishi → **global keydown buffer (200ms)** belgilar + Enter.
- Doimiy `● Готов к сканированию` indikator (scan bar).
- Har skan: **vibro + beep + skan-flash** (yashil=tanildi, sariq=noma'lum).

### 6.2 Barcode turlari
| Prefiks | Tur | Misol | Model |
|---------|-----|-------|-------|
| `C..` | **Quti** (DevicePackage) | `C13A01610006827` | quti kartasi yaratadi |
| `02..` | **Dona** (Device) | `023250110125` | dona qo'shadi |

### 6.3 `detectModelId` xaritasi (barcode `02XYYZ..`)
- `[2]` = faza: `1` / `3` / `4` / `9`
- `[5]` = modul: `0`=PLC, `8`=RF, `9`=GPRS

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
| Topilmasa | `null` — «Выберите товар» kartasi | — |

`detectModelId()` Приход, import va noma'lum skan uchun doim `Стандарт` Товар'ni qaytaradi. «Замена модуля» yangi modul kalitidan `Модифицированный` Товар'ni, u bo'lmasa `Стандарт` Товар'ni tanlaydi. Bir xil modul tekshiruvi barcode'ga emas, Устройство'ning joriy `model_id` qiymatiga qaraydi; shu sabab GPRS → PLC → RF zanjiri ishlaydi. AJ-102 Концентратор uchun modul almashtirilmaydi.

### 6.4 4 ta skan holati
| # | Holat | Backend natija | UI |
|---|-------|---------------|-----|
| 1 | **Quti topildi** | `found, isPackage:true, item_name, barcodes, amount` | Quti kartasi + barcha chiplar |
| 2 | **Dona topildi** | `found, device_id, factory_number, item_name` | "Без коробки"ga dona |
| 3 | **Topilmadi, model aniqlandi** | `found:false, item_id, item_name` | "Без коробки"ga (model bo'yicha) |
| 4 | **Topilmadi, model yo'q** | `found:false, barcode` | `Не распознано` kartasi (ro'yxat tepasida) → "Выберите товар", tanlangach Без коробки'ga ko'chadi |

> **Eslatma (kodbaza fakti — quti topilmadi javobi):** Mavjud kodda quti (`C..`) topilmasa, ПРИХОД (`BatchReceiptApp`) `{found:false, isPackage:true, barcode}` qaytaradi, ПРОДАЖА (`OrderBarcodeApp`) esa `isPackage` siz `{found:false, barcode}` qaytaradi. **Yangi birlashtirilgan `/scan` API har ikki rejimda ham `isPackage:true` ni izchil qaytarishi kerak** (7.3), aks holda mobil topilmagan qutini noto'g'ri "Не распознано dona" sifatida ko'rsatadi.

### 6.5 Dublikat skan
Bir xil barcode qayta skanlansa → toast `Уже отсканировано` (allaqachon skanlandi) + vibro, qo'shilmaydi.

### 6.6 Optimistik qo'shish
Skan natijasi **darhol** ekranga qo'shiladi (server javobini kutmasdan). Server uzilgan bo'lsa, navbatga tushadi.

### 6.7 Qisman quti (chip o'chirish + ochilgan holat)
- To'liq quti `6/6` (yashil pill).
- Chip bosilsa → o'sha dona olib tashlanadi → `4/6`.
- `X < Y` bo'lsa → pill **`частично`** (to'q sariq) bo'ladi.
- **Ochilgan quti chip grid holati:**
  - **Tanlangan chip:** `✓` yashil + to'liq fon (`bg-elevated`), matn `text-primary`.
  - **O'chirilgan chip:** `✓` yo'q + faqat-chegara fon (border `#2E3947`, fon shaffof/`bg-base`), matn `text-secondary` (kulrang `#94A3B8`). Strikethrough YO'Q — faqat xira/chegarali ko'rinish.
- Saqlashda **faqat tanlangan (✓) chiplar** yuboriladi (o'chirilgan chiplar `barcodes` ga kirmaydi, `amount` ham faqat tanlanganlar sonini aks ettiradi).

---

## 7. API SPETSIFIKATSIYASI (QISQA — keyingi etap)

> Bu bo'lim faqat yo'naltiruvchi. **Asosiy e'tibor — ekranlar/dizayn.** Backend API keyingi etapda quriladi.

**Base:** `/api/mobile/v1/`

> **Eslatma (Sanctum):** Sanctum hali o'rnatilmagan. Keyingi etapda `laravel/sanctum` + `HasApiTokens` (User modelda) kerak. Token-asosli auth, **mobil-only** (Filament web auth alohida).

### 7.1 Auth
```
POST /api/mobile/v1/auth/login
  body: { username, password }
  → username = User.username (email EMAS)
  → faqat role ∈ {storekeeper, director}, aks holda 403
  response: { token, user: { id, name, role } }

POST /api/mobile/v1/auth/logout   (Bearer token)
  → { success: true }
```
403 javob:
```json
{ "message": "Доступ запрещён для вашей роли", "code": "ROLE_FORBIDDEN" }
```

### 7.2 References
```
GET  /api/mobile/v1/warehouses        → [{ id, name }]   (Склад/Офис)
GET  /api/mobile/v1/customers?q=...    → [{ id, name, phone }]
GET  /api/mobile/v1/goods              → [{ id, name }]   (tovar dropdown uchun)
POST /api/mobile/v1/customers          → { id, name, phone }   (yangi mijoz)
  body: { name, phone? }
```
> **Eslatma (kodbaza fakti):** Mavjud `OrderBarcodeApp` `mingleData` mijozlarni faqat `['id','name']` bilan oladi (`OrderBarcodeApp.php:50`). Mobil `/customers` endpointi **qo'shimcha `phone`** (va avatar bosh harfi uchun nom) qaytarishi kerak — bu yangi API ishida amalga oshiriladi.

### 7.3 Scan (barcode kontrakti)
```
POST /api/mobile/v1/scan
  body: { barcode, mode: "prihod" | "prodaja" }
```
Quti javob (`C..`, topildi):
```json
{
  "found": true, "isPackage": true,
  "item_id": 11, "item_name": "3 фазный МА309Р 80А",
  "barcodes": "023250110125,023250110126,...,023250110134",
  "amount": 6
}
```
Dona javob (`02..`, topildi):
```json
{
  "found": true, "isPackage": false,
  "device_id": 501, "barcode": "023250120001",
  "factory_number": "...", "item_id": 1, "item_name": "1 фазный МА110Р"
}
```
Quti topilmadi (`C..`, mavjud emas):
```json
{ "found": false, "isPackage": true, "barcode": "C13A01610009999" }
```
Dona topilmadi (model aniqlandi):
```json
{ "found": false, "isPackage": false, "item_id": 11, "item_name": "3 фазный МА309Р 80А" }
```
Dona topilmadi (model yo'q):
```json
{ "found": false, "isPackage": false, "barcode": "023250999999" }
```
> **Eslatma (standartlash):** Mavjud kodda ПРИХОД/ПРОДАЖА `isPackage` ni izchil qaytarmaydi (6.4). **Yangi `/scan` API qatlami har ikki rejimda ham `isPackage` ni doim qaytarishi shart** — shunda mobil "quti topilmadi" (`isPackage:true, found:false`) va "dona topilmadi" (`isPackage:false`) holatlarini ajrata oladi.
> **Eslatma:** `cost`/`price`/`currency` maydonlari javobda bo'lishi mumkin, lekin **mobil UI ularni ko'rsatmaydi va ishlatmaydi**.

### 7.4 Receipt save (ПРИХОД)
```
POST /api/mobile/v1/receipt-save
```
```json
{
  "date": "2026-06-21",
  "warehouse_id": 1,
  "rows": [
    { "item_id": 11, "amount": 6, "barcodes": "023250110125,...,023250110134" },
    { "item_id": 1,  "amount": 1, "barcodes": "023250120001" }
  ],
  "package_barcode": "C13A01610006827"
}
```
> **Backend (mavjud `BatchReceiptApp::save()`):** har barcode → `Device::updateOrCreate(status=InStock=1)`; `Receipt::create({date,item_id,warehouse_id,cost,amount})`; `package_barcode` (TOP-LEVEL) → `linkDevicesToPackage` (`DevicePackage::updateOrCreate` + `device_package_id`). `amount = max(amount, barcode soni)`.
>
> **Backend moslash (aniq checklist):**
> 1. Mobil **`cost` YUBORMAYDI** — backend `cost=0` (yoki null) bilan saqlaydi, web'da to'ldiriladi. `Receipt` observer sklad qoldig'ini `cost`siz ham oshiradi (`cost` faqat moliyaviy hisobotga ta'sir qiladi, **miqdorga emas**).
> 2. Mobil HAR DOIM **`receiptId=null`** (faqat create, edit rejim YO'Q). `save()`ning edit-rejim shoxi (faqat `rows[0]` ishlatadigan, 4-argument `receiptId`) mobil oqimida ishlatilmaydi.
> 3. `date` — mobil yuboradi (yoki backend `now()` default beradi). Device status **`InStock`** (enum int = `1`) bilan yoziladi.

### 7.5 Order save (ПРОДАЖА) — narx/to'lov YO'Q
```
POST /api/mobile/v1/order-save
```
```json
{
  "customer_id": 5,
  "warehouse_id": 1,
  "items": [
    { "item_id": 11, "amount": 6, "barcodes": "023250110125,...,023250110134" },
    { "item_id": 11, "amount": 4, "barcodes": "...,4 ta barcode" },
    { "item_id": 1,  "amount": 3, "barcodes": "023250120001,023250120002,023250130055" }
  ],
  "status": 2
}
```
> **Eslatma (MUHIM):** Mobil **`price`, `payments`, `changes`, `discount`, `currency_id`, `date` (ixtiyoriy) YUBORMAYDI**. Faqat `customer_id` (nullable — "Без клиента"), `warehouse_id`, `items[]`, `status=PROCESSING(2)`.
>
> **Backend moslash (aniq maydon-checklist — `OrderBarcodeApp::save()`, `OrderBarcodeApp.php:155-210`):**
> 1. **Qurilma statusi (CRITICAL biznes-qoida):** Mavjud `save()` har skanlangan barcode uchun `Device::updateOrCreate(...)`da **shartsiz `status => DeviceStatusEnum::Sold`** yozadi. Bu **scope'ning markaziy qoidasiga ZID** — PROCESSING(2) qoralamasi qurilmani sotilgan qilmasligi kerak. **Tuzatish:** `status => Sold` qatorini **status-shartli** qiling — qurilma `Sold`ga **faqat order `status === COMPLETED(3)` (webda)** bo'lganda o'tsin; `PROCESSING(2)` da qurilma statusi **`InStock(1)` saqlanadi** (o'zgartirilmaydi).
> 2. **`currency_id` (major):** `save()` `$data['currency_id']`ni **null-coalesce'siz** to'g'ridan-to'g'ri o'qiydi (`OrderBarcodeApp.php:163`) — mobil uni yubormasa "Undefined array key" xatosi yuz beradi. **Tuzatish:** `currency_id` yuborilmasa backend **default `UZS_ID(1)`** bilan to'ldirsin (`orders.currency_id` NOT NULL bo'lishi mumkin — migratsiyani tekshirish kerak), yoki null-safe o'qish.
> 3. **`date` / `price` / `payments` / `changes` / `discount`:** `save()` `$data['date']`ni ham o'qiydi — backend `now()` default bersin yoki mobil yuborsin. `items[]`da `price` yo'q → backend `0`/null bilan saqlaydi. `payments`/`changes`/`discount` — mobil yubormaydi, backend ularsiz (bo'sh massiv yoki null) PROCESSING qoralama yaratishi kerak.
> 4. **Kafolatlangan payload:** mobil faqat `customer_id` (nullable), `warehouse_id`, `items[]={item_id, amount, barcodes}`, `status=2` yuboradi. `save()`ning yuqoridagi kalitlarga (`currency_id`, `date`, `price`, `payments`, `changes`, `discount`) qattiq bog'liqligi bartaraf etilishi shart.

### 7.6 Photo scan
```
POST /api/mobile/v1/photo-scan   (multipart, image)
```
```json
{
  "devices": [
    { "barcode": "023250110125", "item_id": 11, "item_name": "Устройство — МА309Р" }
  ],
  "packages": [ { "barcode": "C13A01610006827" } ],
  "unrecognized": [ "Не распознано" ]
}
```
> **UI eslatma:** `unrecognized[]` elementlar Результаты ro'yxatida ko'rinadi, lekin `— добавить`da asosiy ekranga **KIRITILMAYDI** (5.5). Faqat `devices[]` + `packages[]` qo'shiladi.

---

## 8. MA'LUMOTLAR MODELI XARITASI

| Mobil tushuncha | Backend model / jadval | Asosiy maydonlar |
|-----------------|------------------------|------------------|
| **Quti** | `DevicePackage` | `barcode` (UNIQUE, `C..`), `container_number`, `model_id` (→goods), `note`; `devices()` hasMany |
| **Dona** | `Device` | `barcode` (UNIQUE, `02..`), `factory_number`, `model_id` (→goods), `device_package_id`, `status` |
| **Tovar** | `Good` (goods); ПРОДАЖА'da `Modules\Trade\Models\Item` (`Item extends Good`) | `id`, `name` (DB'dan keladi, masalan "3 Фазный MA309P 80A") |
| **Mijoz** | `Customer` | `name`, `phone`, `email`, `address`, `note` (region/province yo'q) |
| **Sklad** | `Warehouse` | `id`, `name` (Склад=1, Офис=2); `MainId=1` |
| **ПРИХОД** | `Receipt` + `receipt_devices` | `{date, item_id, warehouse_id, cost, amount}` + device attach |
| **ПРОДАЖА** | `Order` (status=PROCESSING) + `OrderItem` + `order_item_devices` | `{date, customer_id, warehouse_id, status=2}` |

> **Eslatma (tovar nomlari):** ПРИХОД `Good` (Inventory), ПРОДАЖА `Modules\Trade\Models\Item` ishlatadi; `Item extends Good`, ikkalasi ham `goods` jadvaliga ulanadi. Tovar nomlari (`name`) **DB `goods.name`dan keladi** (hardcode emas) — mockupdagi "3 фазный МА309Р 80А" kabi matnlar real DB qiymatlariga qarab o'zgaradi; dizayn ularni **placeholder** sifatida ko'rsatadi.

### 8.1 Enum qiymatlari
**OrderStatusesEnum:**
| Key | Value | Label |
|-----|-------|-------|
| `NEW` | 1 | Новый (Yangi) |
| `PROCESSING` | **2** | **В обработке** (Mobil sotuv shu statusda tushadi) |
| `COMPLETED` | 3 | Завершен (web'da yakunlanadi, stok kamayadi, Device→Sold) |

**DeviceStatusEnum (int qiymatlar bilan):**
| Key | Int | Ma'no | Mobil oqimda |
|-----|-----|-------|--------------|
| `Pending` | **0** | default | — |
| `InStock` | **1** | qabul qilingan / qoralamada qoladigan dona | ПРИХОД saqlash, ПРОДАЖА qoralama (status o'zgarmaydi) |
| `Sold` | **2** | sotilgan | faqat **web COMPLETED(3)** da o'rnatiladi |
| `Defective` | 3 | nuqsonli | mobil oqimda ishlatilmaydi |
| `Returned` | 4 | qaytarilgan | mobil oqimda ishlatilmaydi |

> ПРИХОД saqlashda qurilma `status = InStock` (int **`1`**) bilan yoziladi. ПРОДАЖА qoralama qurilma statusini **o'zgartirmaydi** — u `InStock(1)` qoladi. `Defective`/`Returned` mobil oqimda umuman ishlatilmaydi.

**RolesEnum (5 ta rol; ilovaga kira oladiganlar):**
| Role | Kirish |
|------|--------|
| `storekeeper` | ✓ (Складщик) |
| `director` | ✓ (Директор) |
| `admin` / `operator` / `seller` | ✗ (403) |

### 8.2 Qurilma status o'tishi (asosiy biznes-qoida)
```
ПРИХОД (mobil)        →  Device.status = InStock(1)        [qoldiq oshadi]
ПРОДАЖА (mobil draft) →  Device.status = InStock(1)        [O'ZGARMAYDI, qoldiq o'zgarmas]
WEB Order COMPLETED(3)→  Device.status = Sold(2)           [qoldiq kamayadi]
```
> Stok faqat web'da order `status=COMPLETED(3)` bo'lganda kamayadi (kodbaza fakti: `CalculateWarehouseBalanceFromDate.php` — `o.status = 3` filtri). Mobil PROCESSING(2) qoralamasi qoldiqqa **ta'sir qilmaydi** va qurilmani **`Sold` qilmaydi** (7.5 backend-talab #1).

---

## 9. HOLATLAR VA XATOLAR

| Holat | Yuzaga kelishi | UI reaksiya |
|-------|----------------|-------------|
| **Server uzilishi** | Skan/saqlash paytida tarmoq yo'q | `● Сервер` qizil + navbatga: `⟳ В очереди: N`; tiklanganda avto-yuborish |
| **Dublikat barcode** | Bir xil barcode 2-marta | Toast `Уже отсканировано` + vibro, qo'shilmaydi |
| **Noma'lum barcode** | `found:false`, model yo'q | `Не распознано` kartasi (sariq, ro'yxat tepasida) → `Выберите товар` |
| **Qisman quti** | Chip o'chirilgan | Pill `частично X/Y` (to'q sariq), o'chirilgan chip kulrang chegarali, faqat ✓ chiplar yuboriladi |
| **Bo'sh ro'yxat** | Hech narsa skanlanmagan | Markazda `Сканируйте...` + tugma disabled |
| **Foto tanib bo'lmadi** | Photo-scan natija yo'q | `Штрих-коды не распознаны` + `Повторить` |
| **403 (ruxsatsiz rol)** | admin/operator/seller login | Qizil banner `Доступ запрещён для вашей роли` |
| **Token tugashi** | 401 har qanday so'rovda | Login ekraniga qaytadi + toast `Сессия истекла, войдите снова` (sessiya tugadi) |

---

## 10. CLAUDE DESIGN UCHUN ESLATMA

### 10.1 Umumiy texnik talablar
- **Portret 360×720 dp**, 18:9, faqat vertikal.
- **Dark fon** `#0F1419`, yuqori kontrast.
- **Glove-friendly:** asosiy tugma 64dp, oddiy element 56dp, chip 44dp, status 40dp.
- **Scan-first:** har asosiy ekranda sticky scan bar + `● Готов к сканированию`.
- **Tema:** ПРИХОД=yashil `#22C55E`, ПРОДАЖА=to'q sariq `#F97316` (tugma matni to'q).

### 10.2 Har ekran alohida frame ro'yxati (Claude Design uchun)
1. **Login** — logo + login/parol + ВОЙТИ + 403 banner holati (`● Сервер` neytral).
2. **ПРИХОД** (yashil) — sklad dropdown, scan bar, quti kartasi, "Без коробки", 📷 Фото скан, СОХРАНИТЬ. *Variantlar:* bo'sh / to'la.
3. **ПРОДАЖА** (to'q sariq) — mijoz qatori, sklad, scan bar, to'liq+qisman quti (ochilgan chip holati), "Без коробки", 📷 Фото скан, ПРОДАТЬ. *Variantlar:* mijozsiz / to'la.
4. **Mijoz tanlash modali** — qidiruv, "Без клиента", ro'yxat (deterministik rangli avatar), tanlangan highlight, ＋ Новый клиент + forma.
5. **СКАНИРОВАНИЕ ПО ФОТО** — kamera (320dp), yashil/ko'k/sariq ramkalar + badge, Результаты (✕ o'chirish), — добавить.
6. **Sklad tanlash modali** — Склад/Офис ro'yxati.
7. **Yordamchi:** noma'lum barcode kartasi (ro'yxat tepasida, Выберите товар), Выход tasdiqlash, offline indikator holati.

### 10.3 RUS UI matnlari ro'yxati (mockuplar bilan mos)
| Rus matn | O'zbekcha izoh |
|----------|----------------|
| ● ПРИХОД | Qabul |
| ● ПРОДАЖА | Sotuv |
| ● Готов к сканированию | Skanga tayyor |
| 📷 Фото скан | Foto skan |
| ✓ СОХРАНИТЬ — 📦 N кор. + N шт | Saqlash |
| ✓ ПРОДАТЬ — 📦 N кор. + N шт | Sotish |
| Без коробки | Qutisiz |
| частично N/M | Qisman |
| Не распознано | Aniqlanmadi |
| Выберите клиента / — Без клиента — | Mijoz tanlang / Mijozsiz |
| Поиск по имени или телефону... | Nom yoki telefon bo'yicha qidiruv |
| ＋ Новый клиент | Yangi mijoz |
| Выберите склад / Склад / Офис | Sklad tanlang |
| СКАНИРОВАНИЕ ПО ФОТО | Foto orqali skan |
| Результаты / Устройство / Коробка SN | Natijalar / Qurilma / Quti SN |
| ✓ N уст. / 📦 N / ? N | N qurilma / N quti / N noma'lum |
| Выберите товар | Tovar tanlang |
| Уже отсканировано | Allaqachon skanlandi |
| Доступ запрещён для вашей роли | Ruxsat yo'q (403) |
| Войти / Выйти / Отмена | Kirish / Chiqish / Bekor |
| В очереди: N | Navbatda N |
| Сканируйте штрих-коды / товары | Barcode/tovarlarni skanlang |

> **Eslatma:** Tovar nomlari (masalan "3 фазный МА309Р 80А") DB `goods.name`dan keladi — dizaynda **placeholder** sifatida ko'rsatiladi, real qiymatlar farq qilishi mumkin.

### 10.4 KIRITMASLIK kerak (mockup-spetsifik)
- **"UROVO ToughPad" nomi** — chizilmaydi.
- **O'ng yon P1–P8 apparat tugma paneli** — chizilmaydi (faqat apparat skaner trigger mantig'i qoladi).
- **Landscape layout** — barchasi portretga moslanadi.
- **ПРОДАЖАда narx/valyuta/to'lov/sdacha/chegirma/qarz bloklari** — UMUMAN chizilmaydi.
- **Role-based tab disable** — yo'q, ikkala tab ikkala rol uchun faol.
- **Header badge interaktivligi** — yo'q, barcha badge'lar passiv hisoblagich.

---

*Hujjat oxiri. Bu TZ Claude Design uchun to'liq prompt sifatida ishlatilishi mumkin.*
