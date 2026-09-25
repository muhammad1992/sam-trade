# Расход'ga fayl biriktirish (S3) — amalga oshirish rejasi

Holat: 1–5 bosqichlar amalga oshirildi (natijalar 11-bo'limda). Branch: `kassa-rasxod-file-attach`.

Maqsad: kassadan rasxod kiritilayotganda (va keyin tahrirlanayotganda) unga fayllar (chek, nakladnoy va h.k.) biriktirish mumkin bo'lsin. Fayllar RustFS'da (S3-compatible, private bucket) saqlanadi.

## 0. Kelishilgan qarorlar

Foydalanuvchi javoblari:

- **Q1.** Bitta rasxodga 0–5 ta fayl.
- **Q2.** Fayl ixtiyoriy: faylsiz rasxod avvalgidek saqlanadi.
- **Q3.** Fayl biriktirish ikki joyda bo'ladi:
  - «Касса» sahifasi (Vue, `CashApp`): qo'shish formasi, jadval va tahrirlash oynasi.
  - Filament «Расход» resursi: create/edit formalari va jadval.
  - «Расход по разнице» modali doiradan tashqarida.
- **Q4.** Provayder — **RustFS** (S3-compatible). Laravel'ning standart `s3` drayveri `AWS_ENDPOINT` va path-style endpoint bilan ishlatiladi.

Texnik qarorlar (Claude tavsiyasi):

- Fayllar `spatie/laravel-medialibrary` orqali allaqachon mavjud `media` jadvalida yuritiladi. `expenses` jadvaliga migratsiya **kerak emas**.
- Bucket private. Fayllar faqat vaqtinchalik (presigned) havola orqali ochiladi; havolalar public qilinmaydi.
- Ruxsat etilgan turlar: `jpg/jpeg`, `png`, `webp`, `pdf`, `doc`, `docx`, `xls`, `xlsx`. Har bir fayl ≤ 10 MB. SVG/HTML ruxsat etilmaydi (XSS xavfi bor).
- Brauzer faylni serverga yuboradi (Livewire vaqtinchalik yuklamasi lokal diskda turadi). S3'ga faylni saqlash paytida server yuklaydi. Brauzerdan S3'ga to'g'ridan-to'g'ri yuklash yo'q, shuning uchun bucket CORS kerak emas.
- Soft delete fayllarni saqlab qoladi (restore ishlaydi). Force delete fayllarni S3'dan ham o'chiradi; bu medialibrary'ning standart xatti-harakati.
- Fayl o'zgarishi `expenses` qatoriga tegmaydi, shuning uchun `ExpenseObserver` kassa balansini qayta hisoblamaydi. Bu to'g'ri xatti-harakat.

## 1. Koddan topilgan holat

- Model: [Expense](../Modules/Cash/app/Models/Expense.php). Unda `SoftDeletes` va `#[ObservedBy(ExpenseObserver)]` bor. [ExpenseObserver](../Modules/Cash/app/Observers/ExpenseObserver.php) har bir hodisada `CalculateCashboxBalanceFromDate::run()` chaqiradi.
- Rasxod ikki yo'l bilan yoziladi:
  1. [CashApp](../Modules/Cash/app/Livewire/CashApp.php): `addExpense`, `updateExpense`, `deleteExpense` va `loadExpenses`. Bu Mingle orqali Vue'dan chaqiriladi. Validatsiya qo'lda (`Validator::make`), avtorizatsiya yo'q.
  2. [ExpenseResource](../Modules/Cash/app/Filament/Resources/ExpenseResource.php): Filament create/edit va jadval.
  - Mobil API'da rasxod yo'q.
- Vue: [ExpenseCreateForm.vue](../Modules/Cash/resources/js/CashApp/expenses/ExpenseCreateForm.vue), [ExpensesTable.vue](../Modules/Cash/resources/js/CashApp/expenses/ExpensesTable.vue) (tahrirlash `Dialog`i shu faylda) va [Expenses.vue](../Modules/Cash/resources/js/CashApp/expenses/Expenses.vue). Proplar [CashApp.vue](../Modules/Cash/resources/js/CashApp/CashApp.vue)dan tushadi.
- Mingle'dagi `wire` bu `window.Livewire.find(wireId)`, ya'ni Livewire `$wire`. Komponent `WithFileUploads` ishlatsa, `$wire.upload()` va `$wire.uploadMultiple()` mavjud bo'ladi. Mingle konteyneri `wire:ignore`, shuning uchun Livewire qayta render qilganda Vue qayta yaratilmaydi.
- `loadExpenses()` [Cashbox::expensesQuery()](../Modules/Cash/app/Models/Cashbox.php) UNION'idan xom qatorlar oladi. UNION'da `expenses`, `cashbox_transfers`, `currency_exchanges`, `order_changes` va boshqalar bor. Fayl faqat `source === 'expenses'` qatorlarga tegishli. Bu UNION summalar uchun ham ishlatiladi, shuning uchun **o'zgartirilmaydi**.
- `spatie/laravel-medialibrary ^11.12` o'rnatilgan. `media` jadvali migratsiyasi ham bor: [create_media_table](../database/migrations/2025_02_10_150051_create_media_table.php). Lekin kutubxona amalda ishlatilmayapti (`Contract` modelida faqat trait turibdi). [config/media-library.php](../config/media-library.php): `max_file_size` 10 MB, default disk `public`. Morph map yo'q.
- Composer'da `league/flysystem-aws-s3-v3` **yo'q**, shuning uchun S3 drayveri hozir ishlamaydi. `filament/spatie-laravel-media-library-plugin` ham yo'q.
- [config/filesystems.php](../config/filesystems.php)da standart `s3` disk bor (`throw => false`).
- [config/livewire.php](../config/livewire.php): `temporary_file_upload.disk = null`, ya'ni default disk ishlatiladi (`FILESYSTEM_DISK=local`).
- Hajm cheklovlari:
  - [phpfpm/php.ini](../infrastructure/docker/phpfpm/php.ini): `upload_max_filesize=10M`, `post_max_size=16M`.
  - [nginx app.conf](../infrastructure/docker/nginx/conf.d/app.conf)da `client_max_body_size` yo'q, ya'ni nginx default'i **1 MB**. Telefon rasmi (2–5 MB) hozir 413 xatosi bilan qaytadi.
- Mavjud testlar uslubi: [tests/Feature/CashPageCategoryFilterTest.php](../tests/Feature/CashPageCategoryFilterTest.php) va [tests/Feature/CashboxCategoryResourceTest.php](../tests/Feature/CashboxCategoryResourceTest.php). Ularda `Filament::setCurrentPanel('cash')` va Shield ruxsatlari `Permission::findOrCreate('View:Expense', 'web')` orqali beriladi.

## 2. Infratuzilma

### 2.1 Paketlar (yangi dependency; foydalanuvchi tasdiqlagan)

```bash
composer require league/flysystem-aws-s3-v3:"^3.0" filament/spatie-laravel-media-library-plugin:"^4.0" -W
```

- `league/flysystem-aws-s3-v3` S3 drayveri uchun majburiy.
- Filament plugin `SpatieMediaLibraryFileUpload` komponentini beradi. Busiz Filament formasida medialibrary bilan qo'lda ishlashga to'g'ri keladi.

### 2.2 Disk

`config/filesystems.php`ga alohida disk qo'shiladi:

```php
'expense_attachments' => [
    'driver' => 's3',
    'key' => env('AWS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_DEFAULT_REGION'),
    'bucket' => env('AWS_BUCKET'),
    'url' => env('AWS_URL'),
    'endpoint' => env('AWS_ENDPOINT'),
    'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
    'root' => env('EXPENSE_ATTACHMENTS_ROOT', 'expense-attachments'),
    'throw' => true,
    'report' => false,
],
```

- `visibility` berilmaydi. Ko'p S3-compatible provayderlar obyekt ACL'ini qo'llamaydi, shuning uchun bucket'ning o'zi private qilinadi.
- `throw => true` yuklash xatosini jim yutib yubormaydi (standart `s3` diskida `false`).
- `AWS_ENDPOINT` **ham serverdan, ham foydalanuvchi brauzeridan** ochiladigan manzil bo'lishi kerak (masalan, `https://s3.example.uz` yoki dev'da `http://localhost:9147`). Presigned havolada host ham imzolanadi (SigV4). Shuning uchun Laravel'ning `temporary_url` opsiyasi bilan hostni keyin almashtirish `SignatureDoesNotMatch` xatosiga olib keladi va u ishlatilmaydi.

[Modules/Cash/config/config.php](../Modules/Cash/config/config.php)ga:

```php
'expense_attachments_disk' => env('EXPENSE_ATTACHMENTS_DISK', 'expense_attachments'),
```

Lokal dev'da S3 bo'lmasa `EXPENSE_ATTACHMENTS_DISK=local` qilinadi. `local` diskida `serve => true`, shuning uchun `temporaryUrl()` u yerda ham ishlaydi.

### 2.3 Livewire vaqtinchalik diski

`config/livewire.php` → `temporary_file_upload.disk` aniq `'local'` qilib qo'yiladi. Maqsad: kimdir kelajakda `FILESYSTEM_DISK=s3` qilsa ham, Livewire brauzerdan S3'ga to'g'ridan-to'g'ri yuklashga (CORS talab qiladi) o'tib ketmasin. Hozirgi xatti-harakat o'zgarmaydi, chunki default allaqachon `local`.

### 2.4 Hajm cheklovlari

- `infrastructure/docker/nginx/conf.d/app.conf` `server {}` blokiga: `client_max_body_size 64m;`
- `infrastructure/docker/phpfpm/php.ini`: `post_max_size = 64M` (`upload_max_filesize = 10M` qoladi).
- Sabab: Vue 5 ta faylni `uploadMultiple` bilan **bitta** so'rovda yuboradi, bu 5 × 10 MB gacha bo'ladi. Filament har bir faylni alohida yuboradi.
- **Prod docker'siz ishlaydi** (`make deploy` hostdagi `/usr/bin/php8.4` bilan). Shuning uchun serverdagi nginx (`client_max_body_size 64m`) va php-fpm (`post_max_size = 64M`, `upload_max_filesize = 10M`) konfiguratsiyasi qo'lda o'zgartiriladi. Oldida boshqa proksi bo'lsa, uning limiti ham tekshiriladi.

### 2.5 `.env.example`

Mavjud `AWS_*` qatorlari yoniga:

```dotenv
AWS_ACCESS_KEY_ID=rustfsadmin
AWS_SECRET_ACCESS_KEY=rustfsadmin
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=sam-trade
AWS_ENDPOINT=http://localhost:9147
AWS_USE_PATH_STYLE_ENDPOINT=true

EXPENSE_ATTACHMENTS_DISK=expense_attachments
EXPENSE_ATTACHMENTS_ROOT=expense-attachments
```

Docker bloki: `DOCKER_MINIO_*` o'rniga `DOCKER_RUSTFS_PORT=9147` va `DOCKER_RUSTFS_CONSOLE_PORT=8947`. RustFS konteyneri kalitlarni `AWS_ACCESS_KEY_ID`/`AWS_SECRET_ACCESS_KEY`dan oladi, shuning uchun ilova va RustFS kalitlari bir xil bo'lib qoladi. Bucket (`sam-trade`) RustFS konsolida bir marta qo'lda yaratiladi.

RustFS uchun `AWS_DEFAULT_REGION=us-east-1` qoladi. Path-style majburiy, chunki virtual-host uslubi RustFS'da alohida domen sozlashni talab qiladi.

### 2.6 Dev muhit: RustFS docker xizmati

`docker-compose.yml`dagi ishlatilmayotgan `minio` xizmati `rustfs` bilan almashtiriladi. Parametrlar:

- image `rustfs/rustfs`;
- S3 API `9000`, konsol `9001`;
- `RUSTFS_ACCESS_KEY`/`RUSTFS_SECRET_KEY`;
- ma'lumotlar `trade-rustfs:/data`;
- IP `.8`;
- healthcheck `http://localhost:9000/health`.

Ilova dev'da hostda ishlaydi (`APP_URL=http://localhost:8000`, Postgres `127.0.0.1:5446`), shuning uchun `AWS_ENDPOINT=http://localhost:${DOCKER_RUSTFS_PORT}` ham server, ham brauzer uchun to'g'ri bo'ladi.

## 3. Model va Action

### 3.1 `Expense`

- `class Expense extends Model implements HasMedia`, `use InteractsWithMedia`.
- Konstantalar. Filament, CashApp va Vue (mingleData orqali) bitta manbadan foydalanadi:

```php
public const ATTACHMENTS_COLLECTION = 'attachments';
public const MAX_ATTACHMENTS = 5;
public const MAX_ATTACHMENT_SIZE_KB = 10240;

/** @var array<int, string> */
public const ATTACHMENT_MIME_TYPES = [
    'image/jpeg',
    'image/png',
    'image/webp',
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-office', // ba'zi eski .doc/.xls (masalan, 1C eksporti) fileinfo'da shunday aniqlanadi
];
```

- Kolleksiya:

```php
public function registerMediaCollections(): void
{
    $this->addMediaCollection(self::ATTACHMENTS_COLLECTION)
        ->useDisk(config('cash.expense_attachments_disk'))
        ->acceptsMimeTypes(self::ATTACHMENT_MIME_TYPES);
}
```

- `registerMediaConversions` yozilmaydi: thumbnail va navbat kerak emas.

### 3.2 `SyncExpenseAttachments` action

Fayl: `Modules/Cash/app/Actions/SyncExpenseAttachments.php` (`AsAction`, qo'shni actionlar uslubida). CashApp'ning create va update yo'llari shu action'dan foydalanadi. Filament o'z plugin mexanizmidan foydalanadi.

```php
/**
 * @param  array<int, UploadedFile>  $newFiles
 * @param  array<int, int>  $removeMediaIds
 *
 * @throws ValidationException
 */
public function handle(Expense $expense, array $newFiles = [], array $removeMediaIds = []): void
```

Qoidalar:

1. O'chiriladigan media faqat shu rasxodning kolleksiyasidan olinadi: `$expense->getMedia(Expense::ATTACHMENTS_COLLECTION)->whereIn('id', $removeMediaIds)`. Boshqa rasxodning faylini id orqali o'chirib bo'lmaydi.
2. Hech narsa o'zgartirilishidan **oldin** yakuniy son tekshiriladi: `joriy − o'chiriladigan + yangi > MAX_ATTACHMENTS` bo'lsa, `ValidationException::withMessages(['attachments' => 'Максимум 5 файлов'])` tashlanadi.
3. O'chirish: `$media->delete()` (medialibrary S3 obyektini ham o'chiradi).
4. Qo'shish: `$expense->addMedia($file)->toMediaCollection(Expense::ATTACHMENTS_COLLECTION)`. Disk kolleksiyadan olinadi; asl fayl nomi `media.file_name` va `media.name`da saqlanadi.

## 4. Filament «Расход» resursi

[ExpenseResource::form()](../Modules/Cash/app/Filament/Resources/ExpenseResource.php) — `note` maydonidan keyin:

```php
SpatieMediaLibraryFileUpload::make('attachments')
    ->label('Файлы')
    ->collection(Expense::ATTACHMENTS_COLLECTION)
    ->disk(config('cash.expense_attachments_disk'))
    ->visibility('private')
    ->multiple()
    ->maxFiles(Expense::MAX_ATTACHMENTS)
    ->maxSize(Expense::MAX_ATTACHMENT_SIZE_KB)
    ->acceptedFileTypes(Expense::ATTACHMENT_MIME_TYPES)
    ->openable()
    ->downloadable()
    ->columnSpanFull(),
```

- Plugin create'da yozuv saqlangandan keyin mediani biriktiradi. Edit'da formadan olib tashlangan mediani o'chiradi. `private` bo'lgani uchun preview/open havolalari `getTemporaryUrl()` bilan quriladi.
- `->disk()` aniq beriladi (kolleksiya diskiga tayanib qolinmaydi).

`table()`ga ustun qo'shiladi:

```php
TextColumn::make('media_count')
    ->label('Файлы')
    ->counts(['media' => fn (Builder $query): Builder => $query->where('collection_name', Expense::ATTACHMENTS_COLLECTION)])
    ->icon('heroicon-o-paper-clip')
    ->formatStateUsing(fn (int $state): string => $state > 0 ? (string) $state : '')
    ->alignCenter(),
```

«Расход по разнице» ([ListExpenses](../Modules/Cash/app/Filament/Resources/ExpenseResource/Pages/ListExpenses.php)) o'zgarmaydi.

## 5. «Касса» sahifasi — backend (`CashApp`)

1. `use WithFileUploads;` va:

   ```php
   /** @var array<int, TemporaryUploadedFile> */
   public array $attachments = [];
   ```

2. `mingleData()`ga quyidagi qo'shiladi:

   ```php
   'attachment_rules' => [
       'max_files' => Expense::MAX_ATTACHMENTS,
       'max_size_kb' => Expense::MAX_ATTACHMENT_SIZE_KB,
       'mime_types' => Expense::ATTACHMENT_MIME_TYPES,
   ],
   ```

3. `addExpense($data)`:
   - Rules'ga qo'shiladi:
     - `'attachments' => ['array', 'max:'.Expense::MAX_ATTACHMENTS]`
     - `'attachments.*' => ['file', 'max:'.Expense::MAX_ATTACHMENT_SIZE_KB, 'mimetypes:'.implode(',', Expense::ATTACHMENT_MIME_TYPES)]`
   - Validator'ga input sifatida `[...$data, 'attachments' => $this->attachments]` beriladi.
   - Saqlash bitta `DB::transaction` ichida bajariladi: `Expense::create(Arr::except($validated, 'attachments'))`, keyin `SyncExpenseAttachments::run($expense, $this->attachments)`. S3'ga yuklash xato bersa, rasxod ham yaratilmaydi.
   - `finally` blokida `$this->reset('attachments')` chaqiriladi. Vue har submit'da fayllarni qaytadan yuklaydi, shuning uchun eski vaqtinchalik fayllar keyingi so'rovga o'tib ketmaydi.
4. `updateExpense($data)`:
   - Qo'shimcha maydonlar: `'removed_attachment_ids' => ['nullable', 'array']`, `'removed_attachment_ids.*' => ['integer']`, hamda 3-banddagi `attachments` qoidalari.
   - `Expense::findOrFail()` ishlatiladi.
   - Bitta tranzaksiyada: `update(Arr::except($validated, ['id', 'attachments', 'removed_attachment_ids']))`, keyin `SyncExpenseAttachments::run($expense, $this->attachments, $removedIds)`.
   - `finally` blokida `reset('attachments')`.
5. Qaytariladigan qiymat: muvaffaqiyatda avvalgidek `'success'`. Xatoda `['errors' => array<string, array<int, string>>]` qaytariladi (`Validator` xatolari ham, action'dan kelgan `ValidationException` ham). Hozirgi `response()->json(..., 422)` qaytarish o'rniga shu ishlatiladi. Vue hozir faqat `'success'`ni tekshiradi, shuning uchun bu o'zgarish mavjud oqimni buzmaydi.
6. Yangi metod `getExpenseAttachments(int $expenseId): array`:
   - `$this->authorize('view', $expense)`.
   - Qaytaradi: `list<array{id: int, name: string, mime_type: ?string, size: int, url: string}>`. `url` = `$media->getTemporaryUrl(now()->addMinutes(15))`.
   - Havolalar faqat oyna ochilganda so'raladi; jadval yuklanganda imzolangan URL yaratilmaydi.
7. `loadExpenses()`:
   - Natijadagi `source === 'expenses'` qatorlarning id'lari bo'yicha **bitta** qo'shimcha so'rov yuboriladi: `Media` (`model_type = (new Expense)->getMorphClass()`, `collection_name = attachments`) `model_id` bo'yicha guruhlanadi va sanaladi.
   - Har bir qatorga `attachments_count` qo'shiladi (boshqa source'larda `0`).
   - `Cashbox::expensesQuery()` o'zgarmaydi.
8. `deleteExpense` o'zgarmaydi (soft delete, fayllar qoladi).

## 6. «Касса» sahifasi — Vue

`attachment_rules` `CashApp.vue` → `Expenses.vue` → `ExpenseCreateForm.vue`/`ExpensesTable.vue` zanjiri bo'yicha prop sifatida uzatiladi.

Umumiy yuklash yordamchisi (ikkala komponentda ishlatiladi; alohida composable qilish ixtiyoriy):

```js
const uploadAttachments = (files, onProgress) => new Promise((resolve, reject) => {
    props.wire.uploadMultiple('attachments', files, resolve, reject, (event) => onProgress(event.detail.progress));
});
```

### 6.1 `ExpenseCreateForm.vue`

- `note` qatoriga «Файлы» maydoni qo'shiladi: PrimeVue `FileUpload`.
  - Parametrlar: `mode="advanced"`, `:multiple="true"`, `:auto="false"`, `:showUploadButton="false"`, `:fileLimit="attachmentRules.max_files"`, `:maxFileSize="attachmentRules.max_size_kb * 1024"`, `:accept="attachmentRules.mime_types.join(',')"`.
  - Tanlangan fayllar `@select`, `@remove` va `@clear` orqali `selectedFiles`da saqlanadi.
- Submit oqimi:
  1. Formada `submitting` holati bo'ladi; «Добавить» tugmasi `:loading` bilan bloklanadi (uzoq yuklash paytida ikki marta yuborishning oldini oladi).
  2. `selectedFiles` bo'sh bo'lmasa, avval `await uploadAttachments(selectedFiles, p => progress.value = p)`; yuklash davomida `ProgressBar` ko'rsatiladi.
  3. Keyin `await props.wire.addExpense(dataToSend)`.
  4. `'success'` bo'lsa, fayl tanlovi tozalanadi (`fileUploadRef.value.clear()`) va `loadExpenses` emit qilinadi.
  5. Aks holda `errors.attachments` (va boshqa xatolar) ko'rsatiladi. Fayllar tanlovda qoladi, foydalanuvchi qayta yuborishi mumkin.
  6. Yuklash xato bersa (`reject`), toast ko'rsatiladi va `addExpense` chaqirilmaydi.

### 6.2 `ExpensesTable.vue`

- Yangi ustun «Файлы». `source === 'expenses' && attachments_count > 0` bo'lsa, `pi pi-paperclip` tugmasi soni bilan ko'rsatiladi.
- Tugma bosilganda `wire.getExpenseAttachments(id)` chaqiriladi va `Dialog` ochiladi. Dialogda har bir fayl uchun nomi, hajmi (KB/MB) va «Открыть» havolasi bo'ladi (`<a :href="url" target="_blank" rel="noopener">`). Rasmlar uchun kichik preview ko'rsatish ixtiyoriy.
- Tahrirlash `Dialog`iga «Файлы» bo'limi qo'shiladi:
  - Dialog ochilganda (`attachments_count > 0` bo'lsa) mavjud fayllar `getExpenseAttachments` orqali yuklanadi.
  - Har bir faylning yonida «убрать» tugmasi bor. U faylning id'sini `removedAttachmentIds`ga qo'shadi va fayl ustidan chiziladi. «Сохранять» bosilmaguncha hech narsa o'chirilmaydi, «Отмена» esa hech narsani o'zgartirmaydi.
  - Yangi fayllar uchun `FileUpload` bor. Uning limiti: `max_files − (mavjud − o'chiriladigan)`.
  - «Сохранять» bosilganda: yangi fayllar bo'lsa `uploadAttachments`, keyin `updateExpense({...data, removed_attachment_ids})`. Xatolar 6.1 dagidek ko'rsatiladi.
- O'chirish dialogi o'zgarmaydi.

## 7. Testlar (Pest)

Yangi fayl: `tests/Feature/ExpenseAttachmentsTest.php` (Cash testlari shu papkada).

`beforeEach`:

- `Filament::setCurrentPanel('cash')`.
- Foydalanuvchiga `ViewAny/View/Create/Update/Delete/ForceDelete:Expense` ruxsatlari beriladi (`Permission::findOrCreate`).
- `config(['cash.expense_attachments_disk' => 'expense_attachments'])` va `Storage::fake('expense_attachments')`.
- Temporary URL uchun: `Storage::disk('expense_attachments')->buildTemporaryUrlsUsing(fn (string $path, DateTimeInterface $expiration): string => "https://s3.test/{$path}?expires={$expiration->getTimestamp()}")`.
- Kerakli `Currency`, `Cashbox`, `ExpenseCategory` factory orqali yaratiladi.

Holatlar:

1. **CashApp, fayllar bilan qo'shish:**
   - `Livewire::test(CashApp::class)->set('attachments', [UploadedFile::fake()->image('chek.jpg'), UploadedFile::fake()->create('nakl.pdf', 200, 'application/pdf')])->call('addExpense', [...])`.
   - Kutiladi: rasxodda 2 ta media bor, fayllar fake diskda mavjud, `media.disk === 'expense_attachments'`, keyin `attachments` bo'sh.
2. **CashApp, faylsiz qo'shish** avvalgidek ishlaydi (fayl ixtiyoriy).
3. **Validatsiya** (dataset bilan):
   - 6 ta fayl;
   - `.exe`/`text/html`/`image/svg+xml`;
   - 11 MB fayl.
   - Har birida rasxod ham, fayl ham yaratilmaydi.
4. **`updateExpense`:**
   - `removed_attachment_ids` bo'yicha faqat shu rasxodning mediasi o'chiriladi.
   - Boshqa rasxodning media id'si berilsa, o'sha media o'chmaydi.
   - Yangi fayllar qo'shiladi.
   - `mavjud − o'chiriladigan + yangi > 5` bo'lsa, hech narsa o'zgarmaydi.
5. **`getExpenseAttachments`:**
   - Nom, hajm va vaqtinchalik URL qaytaradi.
   - `View:Expense` ruxsati bo'lmagan foydalanuvchiga `AuthorizationException`.
6. **`loadExpenses`:** `expenses` qatorlarida to'g'ri `attachments_count`, boshqa source'larda `0`.
7. **Filament create:** `CreateExpense` sahifasida fayl bilan yaratish → media biriktiriladi. Filament v4 testing docs'dagi file upload usuli ishlatiladi.
8. **Filament edit:** faylni formadan olib tashlab saqlash → media va fayl o'chadi.
9. **O'chirish:**
   - Soft delete'da media va fayl qoladi.
   - `forceDelete`da ikkalasi ham o'chadi.
10. **Balans:** faqat fayl qo'shilishi/o'chirilishi `cashbox_balances`ni o'zgartirmaydi.

Har bosqichdan keyin quyidagilar bajariladi:

- `vendor/bin/pint --dirty`;
- `php artisan test --compact tests/Feature/ExpenseAttachmentsTest.php`;
- mavjud `tests/Feature/CashPageCategoryFilterTest.php` ham yashil qolishi kerak.

## 8. Bosqichlar (har biri alohida commit, testlar yashil)

1. [x] **Infra**: composer paketlar, `expense_attachments` disk, `cash.expense_attachments_disk`, Livewire temp disk `local`, nginx/php limitlari, `.env.example`.
2. [x] **Model va action**: `Expense` `HasMedia` + konstantalar + kolleksiya, `SyncExpenseAttachments`. Testlar: 4 (action darajasida), 9, 10.
3. [x] **Filament**: `SpatieMediaLibraryFileUpload` va jadval ustuni. Testlar: 7, 8.
4. [x] **CashApp backend**: `WithFileUploads`, `addExpense`/`updateExpense`, `getExpenseAttachments`, `loadExpenses` soni, `mingleData`. Testlar: 1–6.
5. [x] **Vue**: yaratish formasi, jadval ustuni va fayllar oynasi, tahrirlash dialogi. Brauzerda hali tekshirilmagan (11-bo'limga qarang). Qo'lda tekshiriladi: `npm run build`, keyin «Касса» sahifasida jpg + pdf biriktirish, ochish, tahrirda bittasini olib tashlash va yangisini qo'shish.

## 9. Deploy tartibi

1. RustFS'da **private** bucket yaratiladi (anonim o'qish yoqilmaydi). Kalit faqat shu bucket'ga `GetObject/PutObject/DeleteObject` huquqiga ega bo'ladi. Standart `rustfsadmin` login/paroli almashtiriladi.
2. RustFS S3 API'si HTTPS domen orqali ochiladi (masalan, `https://s3.example.uz`). Bu manzilga ilova serveri ham, foydalanuvchi brauzeri ham kira olishi kerak.
3. Server `.env`:
   - `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`;
   - `AWS_DEFAULT_REGION=us-east-1`;
   - `AWS_ENDPOINT=https://s3.example.uz`;
   - `AWS_USE_PATH_STYLE_ENDPOINT=true`.
4. `make deploy` (`composer install` shu yerda bajariladi). Serverdagi nginx va php-fpm limitlari 2.4 bo'yicha o'zgartirilib, xizmatlar qayta yuklanadi.
5. `php artisan migrate:status | grep media`: `media` jadvali prod'da borligi tekshiriladi. Yangi migratsiya yo'q.
6. Tekshiruv: Filament'da rasxodga fayl biriktiriladi, fayl bucket'da `expense-attachments/{media_id}/...` ostida paydo bo'ladi va havola 15 daqiqada eskiradi.

## 10. Doiradan tashqarida va ochiq risklar

- «Расход по разнице» modali, `Income` (приход), mobil API — fayl biriktirish yo'q.
- HEIC formati qo'llanmaydi, chunki brauzer uni ko'rsata olmaydi. Kerak bo'lsa, keyinroq JPEG'ga konvertatsiya bilan qo'shiladi.
- Mavjud fayllarni boshqa diskdan ko'chirish yo'q (hozir rasxodlarda fayl yo'q).
- `CashApp`ning mavjud metodlarida (`addExpense`, `updateExpense`, `deleteExpense`) avtorizatsiya yo'q. Bu reja faqat yangi `getExpenseAttachments`ga `view` tekshiruvini qo'shadi. Qolganlari alohida vazifa. Dev bazada `director` rolida `View:Expense` va `Update:Expense` borligi tekshirildi. Prod'da ham shunday bo'lishi kerak, aks holda fayllar oynasi 403 qaytaradi.
- S3'ga yuklash DB tranzaksiyasi ichida bajariladi (5 × 10 MB gacha). Past yuklamali oqim uchun qabul qilinadi. Tranzaksiya fayl yuklangandan keyin yiqilsa, bucket'da yetim obyekt qolishi mumkin; bu kam uchraydigan holat va ma'lumotga zarar yetkazmaydi.

## 11. Amalga oshirilgan ishlar (2026-09-25)

Commitlar (`kassa-rasxod-file-attach`):

1. Infra: paketlar, `expense_attachments` disk, Livewire `local` temp disk, limitlar, docker'da MinIO → RustFS.
2. `Expense` `HasMedia` + `SyncExpenseAttachments`.
3. Filament: `SpatieMediaLibraryFileUpload` (`preserveFilenames()` bilan, shunda Filament va Vue'da fayl nomi bir xil saqlanadi) va `media_count` ustuni.
4. `CashApp` backend. S3/RustFS xatosi (`FileCannotBeAdded`, `FilesystemException`) `report()` qilinadi va `{errors: {attachments: [...]}}` bo'lib qaytadi. Tranzaksiya tufayli faylsiz rasxod qolmaydi.
5. Vue: umumiy yordamchi [attachments.js](../Modules/Cash/resources/js/CashApp/expenses/attachments.js), yaratish formasi, jadval ustuni, ko'rish oynasi va tahrirlash dialogi.

Tekshiruvlar:

- `tests/Feature/ExpenseAttachmentsTest.php` — 23 test yashil (haqiqiy `.xls`/`.xlsx` fayllar ham). To'liq test to'plami: 488 passed.
- `npm run build` muvaffaqiyatli.
- Haqiqiy RustFS (`rustfs/rustfs:latest`, vaqtinchalik konteyner) bilan qo'lda tekshirildi:
  - path-style yuklash ishladi;
  - presigned GET `200 application/pdf` qaytardi;
  - anonim GET `403` qaytardi (bucket default holatda private);
  - kirillcha nomli fayl (`Накладная-№5.pdf`) saqlandi va presigned havola orqali ochildi;
  - `forceDelete` obyektni RustFS'dan o'chirdi.
- **Brauzerda tekshirilmagan:** vaqtinchalik muhitda (alohida test bazasi, `php -S`) «Касса» sahifasining o'zi ochilishda qotib qoldi. Bu o'zgarishsiz HEAD kodida ham takrorlandi, ya'ni fayl biriktirish bilan bog'liq emas. Vue oqimi ishchi dev muhitda qo'lda tekshirilishi kerak (5-bosqichdagi qadamlar).
