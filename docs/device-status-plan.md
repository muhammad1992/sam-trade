# Qurilma statusini yagona servis orqali yuritish

Holat: Q1–Q25 asosida backend va Android implementatsiyasi yozildi. Lokal bazaga migratsiya va boshlang'ich tarix qo'llandi; status va miqdorlar saqlandi. Quyidagi audit rejalash paytidagi holatni ifodalaydi; bajarilgan ishlar va ishga chiqarish natijasi oxirgi bo'limda qayd etilgan.

## Kelishilgan talablar

- Tovar miqdori `warehouse_balances.amount` orqali yuradi; yangi `goods.amount` maydoni kerak emas. Qurilma statusi miqdor hisobidan mustaqil (Q1).
- `devices.factory_number` bo'yicha kuzatiladigan qurilmaning `devices.status` holati alohida yuritiladi.
- Zavod raqami va barcode biznesda doim bitta qiymat (Q2). Tekshirilgan bazada bo'sh, farqli yoki takroriy zavod raqami topilmadi; boshqa muhitda topilsa avtomatik taxmin bilan to'g'rilanmay, Q20dagi ziddiyatlar hisobotiga kiritiladi.
- Kirim, sotuv, mavjud qurilmani «skladda bor» deb belgilash va boshqa statusga ta'sir qiluvchi harakatlar yagona servis orqali ishlashi kerak.
- Mavjudlikni tasdiqlash yangi kirim yaratmaydi va miqdorni o'zgartirmaydi. Kirim va sotuvning amaldagi hujjatlar orqali miqdor/pul hisobi saqlanadi; status servisi bu hisobni yuritmaydi.
- Hozirgi vazifa skladdagi qurilmalarni zavod raqamlari bo'yicha korobka bilan yoki korobkasiz mavjud qilishni qamrab oladi.
- Zavod raqamlarini «skladda mavjud» deb belgilash mobil ilova orqali bajariladi; backenddagi yagona status servisiga ulanadi.
- Mobil oqim: yangi yoki mavjud korobka va har bir qurilmaning alohida skani (Q3). Korobkasiz tasdiq va qisman to'lgan korobka ham mumkin (Q11).
- Faqat umumiy mavjudlik yetarli; qurilma statusi va mavjudlik tasdig'i uchun aniq sklad yuritish talab qilinmaydi (Q4). Kirim/sotuvning amaldagi sklad bo'yicha miqdor hisobi saqlanadi.
- Mavjudlikni tasdiqlashda `Reserved` o'z holatida qoladi; `Sold` → `InStock` (Q7). Q7 oldingi Q5 qoidasining Reserved qismini almashtirdi. Q5 ning qolgan qismi saqlanadi: `Pending`, `InStock`, `Defective`, `Returned` → `InStock`.
- Web va mobil sotuv bir xil qat'iy qoidani qo'llaydi: oddiy sotuvga faqat `InStock`, tahrirda o'sha sotuvning o'z rezervi hisobga olinadi (Q6). Noma'lum raqamni sotuvning o'zida yaratish istisnosi saqlanmaydi.
- Bazada yo'q qurilma turi barcode'dan aniqlanishi kerak; aniqlanmasa barcode/qurilma bazaga qo'shilmaydi, qo'lda tovar tanlash taklifi qabul qilinmadi (Q8).
- Skanlanmagan qurilmalarning statusi va korobka bog'lanishi o'zgarmaydi (Q9). Korobkalar orasida ko'chirish holati hozir ko'rib chiqilmaydi (Q10); avtomatik ko'chirish kelishilgan deb olinmaydi.
- Kirim/sotuvda raqamlar soni hujjat miqdoridan ko'p bo'lsa xato qaytariladi; miqdor avtomatik oshirilmaydi (Q12). Mavjudlik tasdig'i qoldiq miqdoridan mustaqil.
- Kirim istalgan statusdan, jumladan `Reserved` va `InStock`dan `InStock` qiladi (Q13). Bu mavjudlik tasdig'idan farq qiladi: tasdiq `Reserved`ni saqlaydi. Kirim hujjatining miqdor ta'siri alohida hisoblanadi.
- Sotuvga saqlashda `Reserved`, yakunlashda `Sold` bo'ladi (Q14).
- Tasdiq Soldni yoki kirim Reserved/Soldni InStockga o'tkazgach, oldingi sotuv raqami tarixda saqlanadi. Eski sotuvni oddiy tahrirlash/yakunlash shu qurilmaga avvalgi ta'sirni qayta faollashtirmaydi; uni qayta tanlash umumiy sotuv tekshiruvidan o'tadi (Q15). Reservedni saqlagan mavjudlik tasdig'i mavjud rezervni buzmaydi.
- Tasdiq/kirim/sotuvni bekor qilish oldingi status va tegishli bog'lanishlarni tiklaydi. Keyingi bog'liq amal bo'lsa bekor qilish rad etiladi; avval keyingi amal bekor qilinadi (Q16). Mavjudlik tasdig'ini bekor qilish miqdorni o'zgartirmaydi.
- Aralash skanda to'g'ri raqamlar saqlanadi, turi aniqlanmaganlari qo'shilmaydi va xatolari foydalanuvchiga ko'rsatiladi (Q17).
- Bitta tasdiq bir korobka yoki korobkasiz qurilmalar ro'yxatidan iborat (Q18).
- Hozir online oqim yetarli; saqlashda serverning joriy holati tekshiriladi. Ayni so'rovning tarmoq sabab takror yuborilishi dublikat amal yaratmasligi ko'zda tutiladi (Q19).
- O'tkazishda mavjud `devices.status` boshlang'ich asos bo'ladi; tarix bilan ziddiyatlar alohida ko'rib chiqiladi (Q20). Eski holat yangi fizik skan deb ko'rsatilmaydi; [ADR 0002](adr/0002-device-status-legacy-baseline.md).
- Tasdiq yoki prixod yaratgan yangi qurilmaning amali bekor qilinsa, qurilma yozuvi tarix uchun `Pending` holatida qoladi; shu amal yaratgan korobka bog'lanishi yechiladi (Q21).
- Omborchi o'zi yaratgan mavjudlik tasdig'ini, direktor istalgan tasdiqni bekor qila oladi (Q22). Ikkalasiga ham keyingi bog'liq amal cheklovi tatbiq etiladi.
- Mavjudlik tasdig'i butun hujjat bo'yicha bekor qilinadi; bittalab/qisman bekor qilish bu versiyada yo'q. Bitta qurilmada keyingi bog'liq amal bo'lsa ham butun bekor qilish rad etiladi (Q23).
- Mijoz qaytarishi bazada bor qurilmani istalgan statusda qabul qiladi; eski sotuv hujjati shart emas. Noma'lum qurilma qaytarishning o'zida yaratilmaydi (Q24).
- Yaroqli mijoz qaytarishi oldingi kirim mavjudligidan qat'i nazar `InStock`, nosozi `Defective` qiladi. Sotuv tarixi saqlanadi; qaytarish bekorida oldingi holat tiklanadi, keyingi bog'liq amal bo'lsa rad etiladi (Q25 — tavsiya qabul qilindi).

## Koddan topilgan holat

- `Modules/Trade/app/Livewire/DevicePackageApp.php` korobka saqlanganda qurilmalarga to'g'ridan-to'g'ri `InStock` beradi.
- `Modules/Trade/app/Actions/RecalculateDeviceStatuses.php` mavjudlikni faqat `receipt_devices` orqali aniqlaydi. Kirimsiz mavjud qilingan qurilma qayta hisoblashda `Pending` bo'lib qolishi mumkin.
- `Modules/Trade/app/Import/DevicePackageImport.php` import qilingan qurilmalarni `Pending` bilan yaratadi.
- Mobil sotuv `InStock` holatini tekshiradi; web sotuvda shu darajadagi umumiy tekshiruv yo'q va noma'lum barcode bilan qurilma yaratilishi mumkin.
- Hozirgi holatlar: `Pending`, `InStock`, `Reserved`, `Sold`, `Defective`, `Returned`. `Returned` yorlig'i «Возвращён на завод»; mijoz qaytarishi bilan bir tushuncha deb olinmaydi.

## Doira va keyingi ish uchun chegaralar

Q1–Q25 savollariga javob olindi; Reserved haqidagi keyingi Q7 javobi oldingi Q5dan ustun. Korobkalar orasida ko'chirish Q10 bo'yicha doiradan tashqari. Offline navbat, tasdiqni qisman bekor qilish, aniq sklad bo'yicha qurilma mavjudligi va `goods.amount` qo'shish rejalashtirilmaydi.

Quyidagi jadval nomlari, servis interfeysi va amallar jurnali — kelishilgan biznes qoidalariga mos texnik loyiha. Ular dasturga hali kiritilmagan. Mobil mijoz kodi bu repoda aniqlanmadi; uning tegishli loyihasini ulash implementatsiya bosqichining tashqi bog'liqligi, yangi biznes savoli emas.

## 2026-09-06: kod va sxema auditi

Quyidagilar mavjud xatti-harakatlar, tasdiqlangan yangi biznes qoidalari emas. Kod, migratsiyalar, test matnlari va Boost ulangan bazaning sxemasi tekshirildi. Ikkinchi davra javoblaridan keyin faqat o'qiladigan agregat so'rovlar ham bajarildi; natijalar quyida. To'liq yozuvlar tarixi auditi bajarilmadi, testlar ishga tushirilmadi.

### Miqdor, identifikator va korobka

- `goods` modelida ham, tekshirilgan jadvalda ham `amount` yo'q. Qoldiq hisoblagichi kirim, chiqim, yakunlangan sotuv va boshqa harakatlardan `warehouse_balances.amount` yozadi: [CalculateWarehouseBalanceFromDate](../Modules/Inventory/app/Actions/CalculateWarehouseBalanceFromDate.php), 124–207-qatorlar.
- `devices.barcode` majburiy va unique; `factory_number` nullable, unique emas. Mobil skaner `barcode` bo'yicha qidiradi; kirim/import ko'pincha ikkala maydonga bir qiymat yozadi. Korobka web formasida ular alohida tahrirlanishi mumkin. Shu sabab zavod raqami va barcode tengligini ma'lumotlarga ko'r-ko'rona tatbiq etib bo'lmaydi: [ScanService](../Modules/Mobile/app/Services/ScanService.php), 72–105; [DevicePackageApp.vue](../Modules/Trade/resources/js/DevicePackageApp/DevicePackageApp.vue), 220-qator atrofi.
- `package_devices` jadvali yo'q. Joriy bog'lanish `devices.device_package_id` orqali saqlanadi. Korobka o'chirilsa bu qiymat null bo'ladi; bog'lanish tarixi saqlanmaydi: [DevicePackage](../Modules/Trade/app/Models/DevicePackage.php), 26-qator; [FK migratsiyasi](../Modules/Trade/database/migrations/2026_04_06_213241_ChangeDevicePackageForeignKeyToNullOnDelete.php).
- Korobkaga tarixiy sotilgan qurilmalar ham bog'langan holda qolishi mumkin. Modul almashtirish faqat skladdagi qurilmalar va korobka tovarini o'zgartiradi; bog'langan `Sold` qurilma eski tovarda qoladi. «Korobkaning barcha bog'langan qurilmalari» va «hozir ichida turgan qurilmalar» bir xil to'plam deb olinmaydi: [ModuleReplacementService](../Modules/Trade/app/Services/ModuleReplacementService.php), 135–204.
- `goods.units_per_package` kutilgan sig'im; amaldagi kod uni majburiy to'liqlik sharti qilmaydi. Skan javobidagi `amount` bog'langan qurilmalar soni, bo'sh korobkada esa 1; bu fizik mavjudlik isboti emas: [ScanService](../Modules/Mobile/app/Services/ScanService.php), 47–65.
- Sxema farqi ham bor: Boost ulangan bazada `devices.status` default 1, repodagi qo'shish migratsiyasida esa joriy enum bo'yicha `Pending=0`. Joriy bazaning deploy/migratsiya holatini o'tkazishdan oldin alohida tekshirish kerak; defaultning o'zi qurilma mavjudligiga dalil emas.

### Eski yozuvlar bo'yicha dastlabki agregat tekshiruv

Boost `database-query` orqali ulangan `sam_trade` bazasida faqat SELECT so'rovlari bajarildi. Bu tekshiruv paytidagi natija; boshqa muhitlar uchun qayta tekshiriladi. Individual raqamlar yoki mijozlar ro'yxati olinmadi.

| Tekshiruv | Natija |
|---|---:|
| Jami qurilmalar | 21 107 |
| Bo'sh/null zavod raqami | 0 |
| Barcode'dan farqli zavod raqami | 0 |
| Takroriy, bo'sh bo'lmagan zavod raqami guruhlari | 0 |
| Enumdan tashqari status | 0 |
| Pending / InStock / Sold | 6 090 / 4 633 / 10 384 |
| Reserved / Defective / Returned | 0 / 0 / 0 |
| InStock va yakunlangan sotuvga bog'langan | 122 |
| InStock va aktiv kirim bog'lanishi yo'q | 27 |
| Sold va aktiv kirim bog'lanishi yo'q | 339 |

Aktiv kirim deb soft delete qilinmagan `receipts`ga mavjud `receipt_devices` bog'lanishi olindi. Sotuv tekshiruvi o'chirilmagan `orders` va `order_items` bog'lanishlarini hisobga oldi; NEW/PROCESSING sotuvga bog'langan qurilma bu agregatda topilmadi. 122 va 27 guruhlari kesishishi mumkin, ular qo'shib yuborilmaydi.

Q2 ga mos identifikatorlar bu bazada bir xil, lekin 122 ta InStock/sotuv mos kelmasligida qaysi yozuv biznes haqiqatini ifodalashi ushbu agregatdan bilinmaydi. Kirim bog'lanishining yo'qligi ham o'z-o'zidan noto'g'ri status degani emas. Q20 bo'yicha mavjud status boshlang'ich asos sifatida saqlanadi, ziddiyatlar alohida ko'rib chiqiladi; yozuvlarga hech qanday tuzatish kiritilmadi.

### Status yozuvchilari va integratsiya nuqtalari

| Oqim | Hozirgi xatti-harakat | Yangi rejaga ta'siri |
|---|---|---|
| [DevicePackageApp](../Modules/Trade/app/Livewire/DevicePackageApp.php), 58–126 | Yangi va mavjud qurilmaga `InStock`; tahrirda oldingi korobka tarkibini uzadi | Mavjudlik dalili, status tekshiruvi va qayta qadoqlash alohida aniqlansin |
| [DevicePackageImport](../Modules/Trade/app/Import/DevicePackageImport.php), 20–63 | Yangisi `Pending`; mavjudining faqat korobkasi almashadi | Import mavjudlik tasdig'i hisoblanishini o'zimizcha o'zgartirmaslik |
| [DeviceResource](../Modules/Trade/app/Filament/Resources/DeviceResource/DeviceResource.php), 59–66; [DevicesRelationManager](../Modules/Trade/app/Filament/Resources/DevicePackageResource/RelationManagers/DevicesRelationManager.php), 26–50 | Qo'lda barcha statuslarni berish mumkin; relation manager authorizationni chetlab o'tadi | Servisga ko'chirish va tuzatish huquqi doirasiga kiritish |
| [Mobil ReceiptService](../Modules/Mobile/app/Services/ReceiptService.php), 36–65, 94–109, 213–238 | Tranzaksiya/qulf bor; faqat avvalgi `InStock` rad qilinadi, qolganlariga `InStock` yoziladi | Q13 bo'yicha barcha statuslardan InStock; eski InStock rad qilish olib tashlanadi |
| [Web BatchReceiptApp](../Modules/Inventory/app/Livewire/BatchReceiptApp.php), 127–249 | Status tekshiruvisiz `InStock` yozadi | Mobil/web bir servisdan o'tsin |
| [Mobil OrderDraftService](../Modules/Mobile/app/Services/OrderDraftService.php), 40–100, 121–139 | Faqat `InStock`; `PROCESSING` sotuv yaratib `Reserved` qiladi | Q14 bo'yicha saqlashda Reserved, yakunda Sold saqlanadi |
| [Web OrderBarcodeApp](../Modules/Trade/app/Livewire/OrderBarcodeApp.php), 252–408 | Qulf bor, lekin status yaroqliligini tekshirmaydi; noma'lum barcode yaratishi mumkin | Q6 bo'yicha mobil bilan bir xil qat'iy tekshiruvga o'tadi |
| [OrderObserver](../Modules/Trade/app/Observers/OrderObserver.php), 34–121; [OrderTable](../Modules/Trade/app/Filament/Resources/OrderResource/Tables/OrderTable.php), 188–194 | Status almashtirish va o'chirish qayta hisoblaydi; restore qurilma statusini hisoblamaydi | Inline status, tahrir, o'chirish, restore va alohida qator amallari qamralsin |
| [DeviceReturnService](../Modules/Trade/app/Services/DeviceReturnService.php), 25–69 | Sotuv bog'lanishlarini o'chiradi; yaroqli qaytishni qayta hisoblaydi, brakni bevosita belgilaydi | Qaytarish manbasi va uni bekor qilish tiklanadigan bo'lsin |
| [RecalculateDeviceStatuses](../Modules/Trade/app/Actions/RecalculateDeviceStatuses.php), 31–95 | `Sold > Reserved > receipt_devices > Pending`; `Defective/Returned`ni saqlaydi | Yangi mavjudlik dalili va keyingi amallarni tan oladigan hisob kerak |

Qo'shimcha aniqlangan bog'liqlik: kirimning ikkala oqimi `receipt.amount`ni kamida skanlangan qurilmalar soniga teng qiladi. Q12 bo'yicha bu avtomatik oshirish o'rniga raqamlar miqdordan ko'p bo'lsa xato qaytarishga o'zgaradi. Bu hujjat validatsiyasi; mavjudlik tasdig'iga miqdor cheklovi qo'yilmaydi.

### Bekor qilish va qayta hisoblashdagi uzilishlar

- `Receipt` soft delete ishlatadi, lekin [ReceiptObserver](../Modules/Inventory/app/Observers/ReceiptObserver.php), 22–45, o'chirishda `receipt_devices`ni butunlay uzadi. Restore miqdorni hisoblaydi, qurilma bog'lanishlarini tiklamaydi.
- Web kirim tahriri oldingi raqamlarni uzib tashlaydi; olib tashlangan qurilmalar statusini qayta hisoblamaydi. Ular keyingi hisoblashgacha `InStock` qolishi mumkin.
- Qayta hisoblash tarixni sanaga qarab ketma-ket o'qimaydi. Eski yakunlangan sotuvga bog'langan qurilma yangidan kirim qilinsa, bevosita `InStock` yozuvi keyingi hisoblashda yana `Sold`ga aylanishi mumkin.
- Sotuvni restore qilish va sotuv qatorini alohida o'chirish/tiklash statusni to'liq qayta hisoblamaydi. `(order_item_id, device_id)` unique cheklovi bitta qurilmani turli aktiv sotuvlarga bog'lashni taqiqlamaydi.
- Qaytarish barcha sotuv-qurilma bog'lanishlarini o'chiradi. Bekor qilish ularni qaytara olmaydi; `Defective` ham o'z-o'zidan yechilmaydi. Eski qaytarishni tahrirlash/tiklash keyingi qayta sotuv bog'lanishini ham uzishi mumkin.
- `Returned` enum yorlig'i «Возвращён на завод». Bu oddiy mijoz qaytarishi bilan teng emas; yangi reja ham bu farqni saqlab muhokama qiladi.

## Qarorlar daraxti va birinchi davra javoblari

Quyidagi jadvallar Q1–Q25 javoblarini va Q7dagi tuzatishni saqlaydi. Joriy qoidalar yuqoridagi «Kelishilgan talablar» bo'limida birlashtirilgan.

| Savol | Qaror mavzusi | Foydalanuvchi javobi |
|---|---|---|
| Q1 | Miqdor hisobi | `warehouse_balances.amount` |
| Q2 | Zavod raqami va barcode | Doim bitta qiymat |
| Q3 | Mobil skan tartibi | Yangi/mavjud korobka + har qurilma skani; Q11 keyin korobkasiz oqimni ham tasdiqladi |
| Q4 | Mavjudlik doirasi | Faqat umumiy mavjudlik yetarli |
| Q5 | Avvalgi statusni almashtirish | Dastlab barcha statuslardan InStock tanlandi; keyingi Q7 Reserved uchun istisno kiritdi: Reserved saqlanadi |
| Q6 | Sotuv tekshiruvi | Web va mobil uchun bir xil qat'iy qoida |

Q5/Q7/Q13 ning texnik oqibati: status o'tishi amal turiga bog'liq. Tasdiq Reserved rezervini saqlaydi; kirim esa Reservedni InStockga o'tkazadi. `Defective/Returned`ni doim saqlaydigan yoki tarixiy sotuvni doim ustun qo'yadigan eski hisob yangi talabga mos kelmaydi. Tasdiq/kirimdan keyingi yangi rezerv/sotuv ham tan olinishi kerak. Quyidagi texnik loyiha buning uchun tarixiy bog'lanish va joriy sotuv egasini ajratadi.

Qarorlar daraxtining yakuniy holati:

1. Q1 + Q12 → miqdor hisobi va raqamlar chegarasi kelishildi; mavjudlikda qoldiq o'zgarmasligi testlanadi.
2. Q2 + Q3 + Q8 + Q17 → turi aniqlanmasa yangi yozuv yaratilmaydi; to'g'ri raqamlar saqlanadi, xatolari ko'rsatiladi. Auditda eski farqli qiymat topilmadi; boshqa muhitda topilsa alohida moslashtiriladi.
3. Q3 + Q9 + Q10 + Q11 + Q18 + Q23 → skanlanmaganlar saqlanadi, korobkasiz/qisman mumkin, bir tasdiq bir korobka yoki korobkasiz ro'yxat; faqat butun tasdiq bekor qilinadi. Ko'chirish doiradan tashqari.
4. Q4 + Q5 + Q7 + Q13 + Q15 → umumiy status; tasdiqda Reserved saqlanadi, kirimda yechiladi; tarix qoladi, tugagan eski sotuv ta'siri qayta faollashmaydi.
5. Q6 + Q14 + Q16 + Q24 + Q25 → saqlashda Reserved, yakunda Sold; yaroqli qaytarish InStock, nosozi Defective. Bekor qilish oldingi holatni tiklaydi va keyingi bog'liq amal bo'lsa rad etiladi.
6. Q19 + Q21 + Q22 + Q23 → online; yangi qurilma bekordan keyin Pending qoladi; omborchi o'zinikini, direktor barchasini; tasdiq butunlay bekor qilinadi.
7. Q15 + Q16 → oldingi holat/manba/bog'lanishlarni saqlash va teskari tartibda bekor qilish; jadval sxemasi shu qoidalarga mos taklif qilinadi.
8. Q20 → joriy status boshlang'ich asos, ziddiyatlar alohida ko'rib chiqiladi; rollout va test mezonlari shu qarorni saqlaydi.

### Ikkinchi davra: Q7–Q14

Foydalanuvchi javoblari olindi. Q7 avvalgi Q5ning Reserved qismini tuzatdi; eski sotuv tarixi keyingi Q15da kelishildi. Q10 hozirgi doiradan chiqarildi.

| Savol | Aniq ssenariy | Foydalanuvchi javobi |
|---|---|---|
| Q7 | Tasdiqda Reserved/Sold | Reserved bo'lsa Reserved qolsin; Sold bo'lsa InStock bo'lsin |
| Q8 | Bazada yo'q raqamning turi aniqlanmadi | Bu barcode/qurilma bazaga qo'shilmasin; qo'lda tovar tanlash yo'li kelishilmadi |
| Q9 | Eski korobkadagi 6 qurilmadan 4 tasi skanlandi | Skanlanmaganlari o'z holicha qolsin |
| Q10 | Qurilma bazada A korobkada, xodim B'da skanladi | Bunday holat hozir ko'rib chiqilmaydi |
| Q11 | Korobkasiz qurilma yoki me'yordan kam to'lgan korobka | Korobkasiz ham mumkin, qisman korobka ham mumkin |
| Q12 | Kirim/sotuv miqdori 5, zavod raqamlari 6 ta | Raqamlar miqdordan ko'p bo'lsa xato |
| Q13 | Prixodda avvalgi status, jumladan InStock | Ha, kirim ham istalgan statusdan InStock qiladi |
| Q14 | Sotuv saqlanishi va yakunlanishi | Sotuvga saqlanganda Reserved, yakunda Sold |

Tasdiq bilan kirimning Reservedga turlicha munosabati Q7/Q13da aniq tasdiqlandi. Keyingi davrada tarix, bekor qilishning asosiy tartibi, bir tasdiq hajmi va online oqim Q15–Q20 orqali kelishildi.

### Uchinchi davra: Q15–Q20

Q15–Q20 javoblari olindi. Quyidagi qoidalar tasdiqlandi.

| Savol | Qaror | Foydalanuvchi javobi |
|---|---|---|
| Q15 | Eski sotuv tarixi | Tarix saqlansin, eski ta'sir qayta faollashmasin |
| Q16 | Tasdiq/kirim/sotuvni bekor qilish | Oldingi holat tiklansin, keyingi amal bo'lsa rad etilsin |
| Q17 | 10 raqamdan bittasining turi aniqlanmadi | To'g'ri raqamlar saqlansin, xatolari ko'rsatilsin |
| Q18 | Bitta saqlashning hajmi | Bir korobka yoki korobkasiz ro'yxat |
| Q19 | Online/offline va vaqt | Hozir online ishlashi yetarli |
| Q20 | Eski holatning boshlang'ich manbasi | Joriy status boshlang'ich asos, ziddiyatlar alohida ko'rib chiqiladi |

Ushbu davradan qolgan yangi qurilma, vakolat, bekor qilish hajmi va mijoz qaytarishi masalalari Q21–Q25da kelishildi. Q10dagi korobkalar orasida ko'chirish doiradan tashqarida qoladi.

### To'rtinchi davra: Q21–Q25

Q21–Q25 javoblari olindi; Q25da tavsiya to'liq qabul qilindi.

| Savol | Qaror | Foydalanuvchi javobi |
|---|---|---|
| Q21 | Yangi qurilma amali bekor qilindi | Yozuv qolsin: Pending, yangi bog'lanish yechilsin |
| Q22 | Tasdiqni bekor qilish vakolati | Omborchi o'zinikini, direktor barchasini |
| Q23 | Tasdiqni qisman yoki butunlay bekor qilish | Butun tasdiq birga bekor qilinsin |
| Q24 | Mijoz qaytarishining kirish statusi | Bazadagi qurilma istalgan statusda qabul qilinsin |
| Q25 | Mijoz qaytarishining natijasi va bekor qilinishi | Tavsiya qabul qilindi: yaroqli InStock, nosoz Defective; oldingi kirim shart emas; tarix saqlanadi; bekor qilishga Q16 tartibi |

## Jadval va tarix uchun taklif qilinayotgan texnik yechim

Q15–Q25 asosida quyidagi tuzilma taklif qilinadi. `receipt_devices` mavjud kirim bilan bog'lanish bo'lib qoladi; mavjudlik uchun alohida maqsadli hujjat va qatorlar ishlatiladi. Qurilmaning joriy holati odatdagi modelda, uni tiklashga yetadigan oldingi/yangi holatlar esa amallar jurnalida saqlanadi. Barcha domenni event sourcingga o'tkazish rejalashtirilmaydi.

| Jadval | Taklif qilingan maydonlar va vazifa |
|---|---|
| `stock_confirmations` | `id`, `request_key` unique, so'rov tarkibining hash qiymati, nullable `device_package_id` (bitta korobka yoki korobkasiz), `created_by`, serverdagi `confirmed_at`, izoh, `cancelled_at/by/reason`, takroriy so'rov uchun saqlangan natija |
| `stock_confirmation_devices` | `id`, `stock_confirmation_id`, `device_id`, `device_status_operation_id`, tasdiq vaqtidagi zavod raqami/tovar/korobka nusxasi; unique `(stock_confirmation_id, device_id)`; faqat muvaffaqiyatli qurilmalar |
| `device_status_operations` | `id`, `device_id`, amal turi, manba hujjat/qator va uning amal identifikatori, `previous_operation_id`, aktor/server vaqti, `before_state`, `after_state`, bekor qilish aktori/vaqti/sababi; bir qurilma va bir amal identifikatori uchun unique |
| `devices`ga qo'shimchalar | Joriy amal ko'rsatkichi va nullable faol `order_id`; joriy `status` va `device_package_id` qoladi. Barcode va factory_number bir qiymat sifatida tekshiriladi; ustunlar bu bosqichda olib tashlanmaydi |

Holat nusxasi status bilan birga faol rezerv/sotuv egasi, mavjudlik manbasi, tegishli korobka va tovarni ham ifodalaydi. Faol sotuv egasi barqaror order ID orqali aniqlanadi; tarixiy order_item ID manba sifatida saqlanadi. Web tahrir qatorlarni qayta yaratishi sabab joriy egalik faqat order_item IDga bog'lanmaydi.

Yangi qurilma ro'yxatga olinishi uchun korobkasiz Pending boshlang'ich holat yaratiladi; tasdiq/kirim undan keyingi amal bo'ladi. Bekor qilish shu boshlang'ich holatga qaytadi va qurilmani o'chirmaydi (Q21). Tarixga tegishli qurilma/manba yozuvlari kaskad o'chirish bilan yo'qotilmaydi; FK va snapshotlar shu talab asosida qo'yiladi.

`order_item_devices` tarixiy bog'lanish sifatida saqlanadi; undan «har qanday eski bog'lanish = hozirgi sotuv» xulosasi olinmaydi. `Device::saleOrder()`, mobil javoblar va web ko'rinishlari joriy sotuv uchun faol egani, tarix uchun tarixiy bog'lanishlarni o'qiydi. Oddiy izoh/narx tahriri bekor bo'lgan device ta'sirini qayta qo'llamaydi. Qurilmani shu orderga qayta tanlash alohida tekshiriladigan yangi amal bo'ladi.

`request_key` ayni payload bilan takrorlansa oldingi natija, shu kalit boshqa payload bilan kelsa konflikt qaytariladi. Q17 bo'yicha muvaffaqiyatli raqamlar va ko'rsatilgan xatolar natijasi takroriy so'rovda ham bir xil bo'ladi. Barcha raqamlar yaroqsiz bo'lsa hech qanday qurilma/status o'zgarmaydi. Mavjudlik jadvallari narx/miqdor harakatini yaratmaydi.

Q17dagi qisman muvaffaqiyat mavjudlik tasdig'iga tegishli: xato raqamlar ajratilgach, qabul qilingan to'plamning hujjati/qurilmalari/bog'lanishlari/statuslari bitta tranzaksiyada saqlanadi. DB yoki tizim xatosi bo'lsa shu to'plam to'liq rollback bo'ladi. Kirim/sotuvning moliyaviy hujjatlariga qisman saqlash qoidasi avtomatik ko'chirilmaydi.

Manba hujjatlari uchun idempotency faqat mobile request kalitiga tayanmaydi: observer va controller bir amalni ikki marta qo'llamasligi uchun hujjatning aniq statusga ta'sir qiluvchi amali/reviziyasi ham ajratiladi. Shunchaki bir hujjat IDsi doimiy deduplikatsiya kaliti bo'la olmaydi — saqlash, yakunlash va qayta tanlash alohida amallardir.

`legacy_baseline` qurilmaning joriy holatidan bitta boshlang'ich jurnal yozuvi yaratadi. U fizik tasdiq jadvaliga yozilmaydi. Izchil yagona aktiv sotuv manbasi bo'lsa olinadi; ziddiyatdan taxminiy ega tanlanmaydi. Bazadagi 122 InStock/eski sotuv holatida joriy InStock saqlanadi va eski sotuv joriy egaga avtomatik aylantirilmaydi.

Eski, baseline'dan oldingi hujjatni bekor qilishda oldingi holatni aniq tiklashga yetarli tarix bo'lmasa, servis taxminiy holat qaytarmaydi. Bu yozuv Q20 bo'yicha alohida ko'rib chiqishga chiqariladi. Baseline barcha yo'qolgan eski tarixni qayta yaratdi degan kafolat berilmaydi; yangi amallar uchun esa to'liq oldingi/yangi holat saqlanadi.

Tiklash komandasi eski receipt/order global ustuvorligidan hisoblamaydi: servis qurilmaning oxirgi bekor qilinmagan amal holatini yoki baseline'ni o'qib, joriy status/egalikni tekshiradi va tiklaydi. Yangi tasdiqni qaysi eski hujjat ustun kelib yo'qotishi mumkinligi shu yo'l bilan bartaraf etiladi.

### Bekor qilishni bajarish tartibi

1. Tasdiqni bekor qilishda omborchi hujjat muallifi ekanligi yoki direktor roli tekshiriladi. Tegishli qurilmalar bir xil ID tartibida qulflanadi; har biri uchun keyingi bog'liq amal tekshiriladi. Tekshiruvlar yozishdan oldin o'tadi. Q23 bo'yicha bittasi ham mos kelmasa butun tasdiq bekor qilinmaydi.
2. Q16 bo'yicha keyingi tasdiq ham keyingi amal hisoblanadi, hatto `Reserved → Reserved` yoki `InStock → InStock` bo'lsa ham. Ayni so'rovning idempotent takrori yangi amal emas.
3. Bekor qilinayotgan manbaning qurilma ta'sirlari teskari tartibda yechiladi. Butun sotuv hujjati bekor qilinsa uning rezerv/yakunlash kabi o'z amallari birga ko'riladi; boshqa manbadan keyingi amal qolgan bo'lsa rad etiladi. Holat/manba/bog'lanishlar birgalikda tiklanadi, jurnal o'chirilmaydi.
4. Tasdiq bekori miqdor hisobiga tegmaydi; kirim/sotuv/qaytarish bekorining mavjud miqdor/pul ta'siri tegishli domenning hisoblash mexanizmida, status bilan umumiy tranzaksiyada ishlaydi. Yangi yaratilgan qurilma Pending qoladi, shu amal yaratgan korobka bog'lanishi yechiladi (Q21).
5. Hujjatni restore qilish eski logni yashirin qayta yoqmaydi: joriy holat va sotuvga yaroqlilik qayta tekshiriladigan aniq yangi amal bo'ladi. Tarixiy manba va yangi amal farqlanadi.

Misollar: `Reserved(A) → tasdiq → Reserved(A)`dan keyin A'ni bekor qilish uchun avval tasdiq bekor qilinadi; u A rezervini saqlab oldingi holatni tiklaydi. `Reserved(A) → kirim → InStock`da kirimni bekor qilish A rezervini qaytaradi. `Sold(A) → tasdiq → InStock → Reserved(B)`da B qolgan ekan tasdiqni bekor qilish rad etiladi; A'ni oddiy tahrirlash B'ga ta'sir qilmaydi.

Mavjud modul almashtirish va korobka bog'lanishini o'zgartiradigan yo'llar status o'zgarmasa ham bekor qilishga tegishli keyingi o'zgarish sifatida hisobga olinadi. Q10 bo'yicha yangi korobkalararo ko'chirish funksiyasi qo'shilmaydi. Q23 bo'yicha mavjudlik tasdig'i faqat butun hujjat bilan bekor qilinadi.

## Yagona servis mas'uliyati: taklif

`Modules/Trade/app/Services` ichidagi servis barcha `devices.status` yozuvlari va qayta hisoblash uchun yagona kirish nuqtasi bo'ladi. Mavjud `DeviceModelResolver` va skan/parser imkoniyatlari qayta ishlatiladi; ularning statusni o'zgartirish vakolati bo'lmaydi.

- Servis amallar ma'nosini biladi: mavjudlikni tasdiqlash, kirimni qo'llash/olib tashlash, rezerv/sotuv, qaytarish, tasdiqlangan tuzatish, bekor qilish/tiklash. Shartsiz `setStatus` orqali biznes qoidalarini chetlab o'tish ochiq API bo'lmaydi.
- Tasdiq va kirim ikki alohida qoida: tasdiq Reservedni saqlaydi, kirim esa uni InStockga o'tkazadi. Servis buni operatsiya turi bo'yicha boshqaradi; faqat maqsad statusini uzatish bu farqni ifodalamaydi.
- Reserved/InStock skanida status o'zgarmasa ham mavjudlik dalili saqlanadi va Q16 bo'yicha keyingi amal hisoblanadi. Ayni so'rovni qayta yuborish esa bitta amal bo'lib qoladi.
- Joriy status, amal manbasi, qurilmaning tegishli rezerv/sotuvga egaligi va kelishilgan o'tish qoidalarini tekshiradi; ziddiyatni aniq sabab bilan qaytaradi.
- Mavjudlik dalili, korobka o'zgarishi va status bitta tranzaksiyada saqlanadi. Kirim/sotuvda hujjat va status ham bitta umumiy tranzaksiyada muvofiqlashadi; miqdor va pul hisobi o'z domen xizmatlarida qoladi.
- Qulf olish tartibi izchil bo'ladi; yangi identifikator va mobil takroriy so'rovlar unique cheklovlar bilan ham himoyalanadi. Tekshiruv faqat skan vaqtida emas, saqlash paytida ham bajariladi.
- Observerlar va command yangi qoidalardan o'tadi. Bulk update/delete model eventlarini chaqirmasligi sababli faqat observerga tayanib markazlashtirish yetarli emas. Laravel 12 [mass updates](https://github.com/laravel/docs/blob/12.x/eloquent.md#mass-updates) va [transaction ichidagi lockForUpdate](https://github.com/laravel/docs/blob/12.x/queries.md#pessimistic-locking) hujjatlari Boost orqali tekshirildi.
- Modul almashtirish hozir status yozmaydi, lekin `InStock`, rezerv va oxirgi kirim sanasiga tayanadi. Kirimsiz tasdiqlangan qurilma, joriy korobka tarkibi va vaqt qoidalariga mosligi tekshiriladi.

## Mobil API va foydalanuvchi oqimi

Mavjud `Modules/Mobile` tuzilmasi va `/api/mobile/v1` versiyasi saqlanadi. Yangi Form Request, controller va Eloquent resource mavjud konvensiyalar asosida yaratiladi; yangi kutubxona talab qilinmaydi. Yo'l nomlari texnik taklif: `POST stock-confirmations`, `GET stock-confirmations/{id}`, `POST stock-confirmations/{id}/cancel`.

1. Omborchi yoki direktor bir korobkani tanlaydi/skanlaydi yoki korobkasiz rejimni ochadi. Yangi korobka barcode'i mumkin; bir hujjatga bir nechta korobka qo'shilmaydi.
2. Har bir qurilma alohida skanlanadi. Mavjud qurilma joriy tovari bilan olinadi; yangi raqamning tovari mavjud resolver va tovar yozuvi orqali aniqlanadi. Aniqlanmagan raqam ro'yxatga xato bilan qaytariladi, qurilma yaratilmaydi.
3. Korobkali rejimda mavjud korobka/to'plamning bitta tovar qoidasi tekshiriladi. Yangi korobka uchun tovar bir xil aniqlanishi kerak; turli tovarlardan birini avtomatik taxmin qilib tanlash yo'q. Korobkasiz rejimning o'zi oldingi korobka bog'lanishini o'chirish buyrug'i emas; alohida ko'chirish/chiqarish jarayoni ushbu vazifaga qo'shilmaydi.
4. Ekran qabul qilinadigan raqamlar, mavjud statuslar va xatolarni ko'rsatadi. Korobkaning kutilgan sig'imi ma'lumot uchun ko'rsatiladi; qisman to'lgan korobka saqlanadi. Eski tarkibning skanlanmagan a'zolariga tegilmaydi.
5. Saqlashda `request_key` yuboriladi. Server ruxsat, payload va joriy holatni qayta tekshiradi, qurilmalarni qulflaydi, xato raqamlarni ajratadi va qabul qilinganlarini umumiy servis orqali saqlaydi. Faqat skan paytidagi oldingi javobga ishonilmaydi.
6. Javobda hujjat IDsi, muvaffaqiyatli qurilmalar/yakuniy statuslar va har bir xato raqam uchun sabab qaytadi. Ayni so'rov takrori muallif/ruxsat tekshiruvidan keyin oldingi natijani beradi; boshqa foydalanuvchining natijasi qaytarilmaydi.
7. Tasdiq tarixini ko'rishda faol yoki bekor qilingan holat, muallif, vaqt va qurilmalar ko'rinadi. Bekor qilish faqat butun tasdiq uchun, Q22/Q23 vakolati va keyingi amal tekshiruvi bilan bajariladi. Xato bo'lsa bitta qurilma ham qisman qaytarilmaydi.

Server qabul qilgan amallar tartibi status tarixini belgilaydi; moliyaviy hujjatning hisob sanasi shu tartib o'rnini bosmaydi. Ushbu versiyada offline yig'ish va tasdiqni orqaga sanalash interfeysi qo'shilmaydi. Joriy `/scan`ni o'qish amali holicha saqlash, yangi tasdiq ma'lumotlarini uning mavjud contractini buzmasdan kengaytirish ko'zda tutiladi.

## Kelishilgan status o'tishlari

Tasdiqlangan status natijalari (kirimsiz yangi qurilma yaratishdan oldin Q8 bo'yicha turi aniqlanishi shart):

| Avvalgi status | Mobil mavjudlik tasdig'i | Kirim |
|---|---|---|
| Pending | InStock | InStock |
| InStock | InStock | InStock |
| Reserved | Reserved | InStock |
| Sold | InStock | InStock |
| Defective | InStock | InStock |
| Returned | InStock | InStock |

Mavjudlik tasdig'i miqdorni o'zgartirmaydi; kirim miqdori kirim hujjati orqali hisoblanadi. Sotuvga saqlash Reserved, yakunlash Sold qiladi. Mijoz qaytarishi istalgan mavjud statusdan yaroqli bo'lsa InStock, nosoz bo'lsa Defective qiladi. Quyidagi jadval integratsiya natijalarini ko'rsatadi.

| Amal | Hozir kuzatilgan natija | Yangi qoida holati |
|---|---|---|
| Mavjudlikni tasdiqlash | Maxsus oqim yo'q; web korobka saqlash har qanday statusni `InStock` qiladi | Reserved → Reserved; qolganlari → InStock (Q5/Q7). Miqdor o'zgarmaydi; tarixiy Sold ta'siri Q15 bo'yicha tugaydi |
| Kirim | Ko'p holatdan bevosita `InStock`; mobil faqat avvalgi `InStock`ni rad qiladi | Istalgan status → InStock (Q13), shu jumladan Reserved. Kirim hujjatining miqdori alohida hisoblanadi |
| Sotuv NEW/PROCESSING | Qayta hisoblashda `Reserved` | Saqlanganda Reserved (Q14); web/mobil bir xil qat'iy tekshiruv (Q6) |
| Sotuv COMPLETED | Qayta hisoblashda `Sold` | Yakunlanganda Sold (Q14); eski sotuv ta'siri keyingi kirim/tasdiqdan so'ng avtomatik qayta faollashmaydi (Q15) |
| Sotuv o'chirish | Qolgan manbalardan qayta hisoblanadi: boshqa sotuv `Sold/Reserved`ni saqlashi mumkin; `Defective/Returned` saqlanadi; qolganida receipt bo'lsa `InStock`, bo'lmasa `Pending` | Q16: oldingi holat/manba tiklanadi; keyingi bog'liq amal bo'lsa rad etiladi |
| Yaroqli mijoz qaytarishi | Sotuv bog'lanishi o'chadi; receiptga qarab `InStock/Pending` | Istalgan mavjud statusdan InStock, oldingi kirim shart emas; tarix saqlanadi; Q16 bo'yicha bekor qilinadi (Q24/Q25) |
| Nosoz mijoz qaytarishi | Bevosita Defective yoziladi | Istalgan mavjud statusdan Defective; tarix saqlanadi; Q16 bo'yicha bekor qilinadi (Q24/Q25) |
| Qo'lda brak / zavodga qaytarish | `Defective/Returned`ni formadan tanlash mumkin, umumiy hisob ularni saqlaydi | Mavjud amallar/huquqlar yangi servisga ulanadi va tarix yozadi; alohida yangi zavodga jo'natish jarayoni qo'shilmaydi. Keyingi tasdiq/kirim bu holatlarni InStockga o'tkazishi mumkin |
| Korobka amallari | Statusga ta'sir yo'llarga qarab farq qiladi | Skanlanmagan tarkib saqlanadi; korobkasiz/qisman mumkin. Korobkalar orasida ko'chirish hozirgi doiradan tashqari (Q10) |

## Bosqichma-bosqich amalga oshirish rejasi

Quyidagi bosqichlar kelishilgan implementatsiya ketma-ketligi; joriy bajarilish holati oxirgi bo'limda. Har bir bosqich kichik ishlaydigan commit va tegishli tekshiruv bilan yakunlanadi; kodni bosqichma-bosqich yozish yangi va eski status yozuvchilarini ishlab turgan tizimda aralashtirish degani emas.

| Bosqich | Ish | Tugallanganlik mezoni |
|---|---|---|
| 1. Sxema va boshlang'ich holat | Uch yangi jadval, model/relations, current-operation/active-order maydonlari, unique/FK/indekslar, Pending boshlang'ich holat, bekor qilish maydonlari | Migratsiyalar va model testlari ishlaydi; tarix yo'qolmaydi; yangi status yo'li hali yoqilmaydi |
| 2. Yagona servis | Tasdiq/kirim/rezerv/yakunlash/qaytarish/tuzatish/bekor qilish amallari, before/after nusxalar, ID tartibidagi qulflar, qayta yuborish himoyasi | Kelishilgan status matritsasi, Reservedni saqlash, Q15 tarix va Q16/Q21 bekor qilish testlari o'tadi |
| 3. Kirim va sotuv integratsiyasi | Mobile ReceiptService/OrderDraftService, web BatchReceiptApp/OrderBarcodeApp, Order/Receipt/OrderItem observerlari, inline status, tahrir/o'chirish/restore | Ikkala interfeys bir xil qoidada; raqamlar miqdordan ko'p bo'lsa xato; eski hujjat joriy egalikni qayta faollashtirmaydi; hisoblar regressiyasi yo'q |
| 4. Qolgan yozuvchilar va o'qishlar | DeviceReturnService, qo'lda status formasi, korobka formasi/relation manager/import, recalc command, Device::saleOrder va status tarixi; modul almashtirish bog'liqligi | Statusni servissiz yozadigan amaliy yo'l qolmaydi; joriy sotuv va tarix farqlanadi; import ro'yxatga olish sifatida qoladi |
| 5. Mobil tasdiq | Request/controller/resource, saqlash/ko'rish/bekor qilish, muallif huquqi, xatolar bilan qisman muvaffaqiyat, bitta korobka yoki korobkasiz ro'yxat; tegishli mobil mijozdagi ekran | Q17–Q19/Q22/Q23 API va mobil oqimda ishlaydi; faqat backend endpoint bilan vazifa bajarildi deb hisoblanmaydi |
| 6. O'tkazishni tayyorlash | Deployment muhitida qayta read-only audit, bir martalik legacy_baseline, ziddiyatlar hisoboti, takror ishga tushirish himoyasi va tiklash tekshiruvi | Qurilma statuslari va miqdorlar oldin/keyin bir xil; noaniq tarix uydirilmaydi; migratsiya/default farqlari ko'rib chiqilgan |
| 7. Birgalikda ishga chiqarish | Statusga ta'sir qiluvchi yozuvlarni vaqtincha to'xtatish, joriy holatni baselinega olish, tekshirilgan barcha yozuvchilarni birga almashtirish, keyin yozuvlar va mobil oqimni yoqish | Baseline bilan parallel eski yozuv oralig'i yo'q; birinchi yangi tasdiqni eski recalc/import/observer buzolmaydi |
| 8. Yakuniy qabul | Tegishli Pest regressiyasi, PostgreSQL parallel amallar, mobil amaliy tekshiruv, PHP formatlash va status/miqdor nazorati | Quyidagi qabul ssenariylari o'tadi; yangi amallar tarixini saqlagan rollback tartibi tayyor |

O'tkazishni takrorlash yangi amallardan keyingi holatni eski baseline bilan bosmaydi. Rollback jurnal yoki tasdiqlarni o'chirmaydi; yangi tarixni tan olmaydigan eski kodga yozuvlarni yoqqan holda qaytilmaydi. Zarur bo'lsa yozuvlar to'xtatilgan holatda mos versiya tiklanadi. Lokal o'tkazish natijasi quyida qayd etilgan; boshqa muhitlar uchun shu tartib alohida bajariladi.

## Test rejasi

Testlar Pest orqali mavjud modul tuzilmasida yoziladi. Quyidagi holatlarning kutilgan natijalari Q1–Q25 bilan belgilangan.

| Yo'nalish | Tekshiriladigan holatlar |
|---|---|
| Miqdordan mustaqillik | Tasdiq, takroriy so'rov va bekor qilish `warehouse_balances.amount` hamda miqdor/pul hujjatlarini o'zgartirmaydi; qoldiq nol yoki raqamlar sonidan farqli bo'lsa ham status kelishilgan qoidaga muvofiq yuradi |
| Mavjudlik | Reserved → Reserved; Pending/InStock/Sold/Defective/Returned → InStock; korobkali/korobkasiz; faqat skanlangan qurilmalar tasdiqlanishi |
| Kirim va sotuv | Kirimda har bir status → InStock, shu jumladan Reserved; sotuvga saqlash → Reserved, yakunlash → Sold; raqamlar miqdordan ko'p bo'lsa xato va miqdor avtomatik oshmasligi |
| Qaytarish | Har bir mavjud statusdan yaroqli InStock/nosoz Defective; eski sotuv yoki receipt talab qilinmasligi; noma'lum qurilma yaratilmasligi; sotuv tarixining saqlanishi va bekor qilish |
| Identifikator | Yangi yozuvlarda barcode va factory_number tengligi; turi aniqlanmagan yangi raqam bazaga yozilmasligi; eski farqli/bo'sh/dublikatlar, noto'g'ri format, mavjud o'zgartirilgan tovar |
| Korobka | Qisman tarkib, eski skanlanmagan a'zolarning saqlanishi, korobkasiz qurilma, tarixiy Sold a'zolar, model mosligi, ixtiyoriy sig'im, bekor qilishdan keyingi tarkib; korobkalar orasida ko'chirish doiradan tashqari |
| Status tarixi | Kirimsiz tasdiq → recalc; Reserved → tasdiq → recalc holatida Reserved saqlanishi; Sold/brak → tasdiq → recalc holatida InStock saqlanishi; Reserved → kirim → recalc holatida InStock; tasdiq → yangi rezerv/sotuv; eski sotuvni tahrir/yakunlash; qaytarish → qayta sotuv → eski qaytarishni tahrir/restore qilish |
| Bekor qilish | Keyingi amal bo'lmasa oldingi status/manba/bog'lanishlar tiklanishi; keyingi tasdiq/kirim/sotuv bo'lsa rad etilishi; Reserved→Reserved tasdiqni bekor qilish rezervni buzmasligi; bittasida konflikt bo'lsa butun tasdiq bekor bo'lmasligi; yangi qurilma Pending qolishi va yangi bog'lanish yechilishi; qayta bekor qilish va restore |
| Qisman muvaffaqiyat | 10 ta raqamdan 1 turi aniqlanmagan: 9 tasi saqlanadi, 1 xato ko'rsatiladi; faqat xatoli to'plamda o'zgarish yo'q; DB xatosida qabul qilingan to'plam birga rollback; bir so'rov takrorida 9 muvaffaqiyat/1 xato natijasi va yozuv soni saqlanadi |
| Bir vaqtdagi amallar | Ikki sotuv, sotuv + tasdiq, kirim + rezerv, takroriy mobil POST; muvaffaqiyatsizlikda dalil/korobka/statusning birga rollback bo'lishi |
| Huquqlar | Omborchi o'zinikini bekor qiladi, boshqaniki rad etiladi; direktor ikkalasini bekor qila oladi; keyingi amal cheklovi direktor uchun ham ishlaydi; boshqa rollar rad etiladi; boshqa foydalanuvchining request_key natijasi ochilmaydi; mavjudlikka yangi sklad cheklovi kiritilmaydi |
| O'tkazish | Joriy statusning aynan saqlanishi; qayta ishga tushirish, manbasi yo'q legacy holat, tarix ziddiyati, yangi/eskidan olingan statusni qayta hisoblashda barqarorlik; legacy yozuvning yangi fizik tasdiq deb ko'rsatilmasligi |

Saqlab kengaytiriladigan mavjud testlar: `Modules/Mobile/tests/Feature/{DeviceStatusLifecycleTest,ReceiptTest,OrderTest,ScanTest}.php`, `Modules/Trade/tests/Feature/{DeviceReturnTest,DevicePackageModelGuardTest,DeviceModelResolverIntegrationTest,ModuleReplacementTest}.php`. Web kirimning save/edit yo'li uchun qo'shimcha regressiya qamrovi kerak; mavjud Inventory barcode testi exportni tekshiradi. Receipt testidagi Sold → kirim misolida eski sotuv hujjati yo'q, shuning uchun tarix ziddiyatini qamramaydi.

Bir vaqtdagi amallar PostgreSQLda, alohida tranzaksiyalar bilan tekshiriladi. Amalga oshirishda tegishli fayllar `php artisan test --compact <fayl>` bilan tekshiriladi va PHP o'zgarishlari uchun `vendor/bin/pint --dirty` bajariladi. Dastlabki rejalash bosqichida testlar ishga tushirilmagan; keyingi implementatsiyaning haqiqiy tekshiruv natijalari quyida.

Reja hujjatlari uchun lokal havolalar, ortiqcha qator oxiri bo'shliqlari va yakuniy newline tekshirildi.

## Amalga oshirilgan ishlar va ishga chiqarish

- `DeviceStatusService` hamda uch jurnal/tasdiq jadvali yaratildi; joriy amal va aktiv order alohida saqlanadi. Kirim, sotuv, qaytarish, korobka, import, qo'lda tahrir, modul almashtirish va umumiy jadvalni ishlatadigan eski Repair modeli ham shu xizmat orqali ishlaydi.
- Bekor qilish manba bo'yicha va zarur holda aynan sotuv yakuni bo'yicha bajariladi. `Reserved → tasdiq → Sold` ketma-ketligida orderni PROCESSINGga qaytarish faqat yakunlash amalini yechadi; keyin tasdiq, so'ng rezerv bekor qilinadi. O'chirish va restore uchun aniq guruh kaliti saqlanadi; eski olib tashlangan qatorlar qayta tiklanmaydi.
- Web/mobil validatsiyasi, mobil POST/GET/history/cancel, qisman muvaffaqiyat va takroriy so'rov himoyasi mavjud. Android `../sklad` loyihasidagi inventarizatsiya ekraniga tarix va butun tasdiqni bekor qilish ulandi. Turi noma'lum barcode uchun eski qo'lda tovar tanlash yo'li olib tashlandi.
- `trade:initialize-device-status-history` odatda faqat audit qiladi. `--apply` joriy holatni idempotent baseline sifatida saqlaydi va testingdan tashqarida maintenance rejimini talab qiladi. History bor migratsiyani rollback orqali o'chirish rad etiladi.

Ishga chiqarish tartibi: DB zaxirasini olish; web va queue/status yozuvlarini to'xtatish; migratsiyalar holatini tekshirib yangi `2026_09_06_231959_create_device_status_history_tables.php` migratsiyasini qo'llash; audit va `trade:initialize-device-status-history --apply`ni bajarish; status/miqdor oldin-keyin bir xil ekanligini tekshirish; yangi web/worker/mobile versiyalarini birga yoqish. Ziddiyatlar avtomatik tuzatilmaydi.

Tekshiruv natijalari: Mobile, Trade, Inventory regressiyasi, receipt integratsiyasi va PostgreSQLdagi alohida jarayonlar bilan parallel yozuvlar — **240 test, 1054 assertion**; Android — **50 test**, `lintDebug` va `assembleDebug` muvaffaqiyatli; web `npm run build` va PHP `pint --dirty` o'tdi. Yig'ilgan Android APK emulatorga o'rnatildi va login ekrani ochilishi tekshirildi.

### 2026-09-06: lokal bazaga qo'llash natijasi

Muhit `local`, PostgreSQL bazasi `sam_trade` (`localhost`) ekanligi tekshirildi. Ilova maintenance rejimiga o'tkazildi; faol queue/Octane/Horizon jarayonlari aniqlanmadi. Faqat yangi status migratsiyasi pending edi va aynan shu migratsiya bajarildi. Boshlang'ich tarix yozilib, quyidagi nazoratlar o'tgach `php artisan up --no-interaction` bilan ilova qayta ochildi.

- Migratsiyadan oldingi zaxira: `storage/app/private/device-status-backups/sam_trade-before-status-20260906-183833.dump`. Hajmi 1 082 340 bayt; `pg_restore --list` 647 ta yozuvni o'qidi. Zaxira gitga kiritilmaydi.
- Jami **21 107** qurilmaga **21 107** boshlang'ich tarix yozuvi yaratildi. Tarix ko'rsatkichi yo'q qurilmalar — **0**; fizik mavjudlik tasdig'i sifatida yaratilgan yozuvlar — **0**.
- Qurilma ID/status juftliklarining oldin/keyin nazorat summasi bir xil: `fd7fefdd4bccd33c4bd44cc0d93f2cbc`.
- **1 066** ta `warehouse_balances` yozuvidagi ID/amount juftliklarining oldin/keyin nazorat summasi bir xil: `407f71c236c6c15be67da6d8e7101f48`.
- Noto'g'ri statuslar, barcode/factory_number nomuvofiqligi va takrorlangan factory_number guruhlari — **0**.
- Alohida tekshiruv uchun **32** ta Reserved/Sold qurilmada joriy sotuv manbasi aniqlanmadi; **122** ta InStock qurilma yakunlangan sotuv bilan bog'langan. Ularning statuslari o'zgartirilmadi va tarixiy sotuv ta'siri qayta faollashtirilmadi. Ikkinchi guruhning o'zi status xatoligini isbotlamaydi.
- Ushbu **154** qurilmaning ID, factory_number, status, tekshirish sababi va bog'langan order IDlari `storage/app/private/device-status-backups/legacy-status-review-20260906.json` fayliga saqlandi. Fayl gitga kiritilmaydi.

Bu natija lokal muhitga tegishli. Production bazasiga o'tkazish bajarilmadi.
