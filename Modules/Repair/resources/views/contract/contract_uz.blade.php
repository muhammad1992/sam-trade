<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shartnoma - {{ $contract->number }}</title>
</head>
<body>
<div class="main">
    <div class="head">
        <div class="headtext2" style="text-align: center;"><h3 class="number">SHARTNOMA №{{ $contract->number }}</h3>
        </div>
        <div class="headtext2" style="text-align: center;"><h3 class="number">TA'MIRLASH VA TEXNIK XIZMATLARI </h3>
        </div>
    </div>
    <br>
    <div style="width: 100%; position: relative;">
        <div style="float: left; text-align: left; width: 50%; ">{{ $contract->repair->province->name }}</div>
        <div style="float: right; text-align: right; width: 50%;">
            «{{ \Carbon\Carbon::parse($contract->date)->translatedFormat('d') }}» {{ \Carbon\Carbon::parse($contract->date)->translatedFormat('F') }} 2024 yil
        </div>
        <div style="clear: both;"></div>
    </div>
    <br>
    <br>
    <div class="block">
        <div class="numtext">
            <span>{{ $contract->contragent->name }} bundan keyin “Buyurtmachi” deb yuritiladi va direktor J.A.
                Xalimov vakili bo‘lgan “Sam Elektrohisoblagich” MChJ, bundan keyin “Pudratchi” deb yuritiladi, boshqa
                tomondan, har biri alohida-alohida Nizom asosida ish yuritadi. Tomon sifatida ushbu Shartnomani
                quyidagi hollarda tuzdilar:
            </span>
        </div>
    </div>
    <div class="head" style="margin-top: 15px;">
        <div class="headtext2" style="margin: auto; text-align: center;"><h3 class="number">1. Shartnoma mavzusi.</h3>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span>1.1.	Pudratchi Buyurtmachi tomonidan taqdim etilgan Xitoyning "Shenzhen Kaifa Technology (Chengdu)
                Co., Ltd" zavodida ishlab chiqarilgan elektr energiyasi hisoblagichlariga texnik xizmat ko'rsatish va
                ta'mirlash bo'yicha ishlarni bajarish (xizmat ko'rsatish) majburiyatini oladi (keyingi o'rinlarda
                uskunalar).
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>1.2. Buyurtmachi Pudratchining ish haqini ta'mirlash sanasida amaldagi tariflar bo'yicha to'lash majburiyatini oladi.</span>
        </div>
    </div>
    <br>
    <div class="head" style="margin-top: 15px;">
        <div class="headtext2" style="margin: auto; text-align: center;"><h3 class="number">2.Tomonlar o'rtasidagi munosabatlar.</h3></div>
    </div>
    <div class="block">
        <div class="numtext">
            <span>2.1. Ushbu Bitim ishtirokchisi boshqa Tomonning mulkini tasarruf etish huquqiga ega emas.</span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>2.2. Ushbu Shartnoma Tomonlar o'rtasida yoki uchinchi shaxslar bilan tuzilgan boshqa Shartnomalar
                bo'yicha o'z majburiyatlarini bajarishlariga to'sqinlik qila olmayd.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>2.3. Tomonlar bir-birlarining uchinchi shaxslar bilan qilgan biznes operatsiyalari uchun javobgar emaslar.</span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>2.4. Pudratchi, agar uskunani ta'mirlash va texnik xizmat ko'rsatish vaqtida muayyan turdagi
                ishlarni bajarish uchun texnik imkoniyatga ega bo'lmasa, ishni bajarish uchun uchinchi shaxslarni
                jalb qilish huquqiga ega. Bu kelishilgan narxga ta'sir qilmaydi.
            </span>
        </div>
    </div>
    <br>
    <div class="head" style="margin-top: 15px;">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <h3 class="number">3. Xizmat ko'rsatish tartibi, shartlari va to'lov tartibi.</h3>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span>3.1. Buyurtmachi uskunani ta'mirlashga topshirganda, Buyurtmachi mahalliy elektr tarmog'i kompaniyasi
                tomonidan tuzilgan Hisoblagichni olib tashlash to'g'risidagi guvohnomani taqdim etishi kerak, unda
                hisoblagich olib tashlangan joyning manzili va hisoblagichning oxirgi ko'rsatkichi (agar u displeyda
                ko'rsatilsa) ko'rsatilgan.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>3.2. Bunday holda, Pudratchi pullik diagnostika o'tkazishga majburdir. Diagnostika muddati 3 ish kunidan oshmaydi
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>3.3. Keyindiagnostika o'tkazgan holda, Pudratchi Buyurtmachini ta'mirlash imkoniyati, ta'mirlash
                muddati va narxi to'g'risida xabardor qilishi shart.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>3.4. Agar ta'mirlash kelishilgan bo'lsa, Pudratchi to'lov uchun schyot-faktura beradi va agar ehtiyot
                qismlarga buyurtma berish talab qilinmasa, ishni 15 ish kunidan ko'p bo'lmagan muddatda bajarish
                majburiyatini oladi. Buyurtmachi schyot-fakturani olgandan keyin 3 ish kuni ichida to'lash majburiyatini
                oladi.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>3.5. Agar siz boshqa shahar/mintaqa/mamlakatdan ehtiyot qismlarga buyurtma berishingiz kerak
                bo'lsa, vaqt qo'shimcha ravishda kelishib olinadi.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>3.6. Ish tugagandan so'ng, Buyurtmachi ta'mirlangan uskunani va tegishli hujjatlarni (bajarilgan ish
                sertifikati, kafolat talon, schyot-faktura) o'zini o'zi olib ketish yo'li bilan oladi.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>3.7. Ushbu Shartnoma bo'yicha ishlarning narxi Pudratchi tomonidan ushbu Shartnoma tuzilgan paytda
                amalda bo'lgan standart chakana narx asosida belgilanadi.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>3.8.	Ish va ehtiyot qismlar uchun to'lov naqd pulda yoki bank kartasi orqali Pudratchining bank
                hisob raqamiga to'lov uchun schyot-fakturani olgandan keyin 3 ish kuni ichida amalga oshiriladi.
                Ishlar ta'mirlash ishlarini va ehtiyot qismlar narxini 100% oldindan to'lash asosida amalga oshiriladi.
            </span>
        </div>
    </div>
    <br>
    <div class="head" style="margin-top: 15px;">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <h3 class="number">4. Kafolat majburiyatlari. Mas'uliyat.</h3>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>4.1. Pudratchi ta'mirlangan uskunaning 3 (uch) oy davomida ishlashiga kafolat beradi. Kafolat muddati
                davomida hisoblagichda nosozliklar aniqlansa, uskunaning muhrlari buzilmagan holda Pudratchiga qaytariladi.
            <br>Pudratchi ekspluatatsion hujjatlar talablarini buzgan holda o'rnatilgan, ekspluatatsiya qilingan, tashilgan va saqlangan va mexanik shikastlangan uskunalar uchun javobgar emas.
            <br>Kafolatlar quyidagi hollarda qo'llanilmaydi:
            <br>- 275V dan yuqori tarmoq kuchlanishini ta'minlash;
            <br>- terminal qutisi va/yoki hisoblagich korpusining yonishi.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>4.2. Agar ta'mirlangan asbob-uskunalar Pudratchining aybi bilan ishlamay qolsa, Pudratchi, agar
                ehtiyot qismlarga buyurtma berish talab qilinmasa, ushbu uskunani olgan kundan boshlab 5 kun ichida
                nosoz uskunani ta'mirlash majburiyatini oladi. Agar ehtiyot qismlarga buyurtma berish kerak bo'lsa,
                shartlar qo'shimcha ravishda kelishib olinadi. Agar siz kafolatli ta'mirlash shartlariga rozi
                bo'lmasangiz, Buyurtmachi ta'mirlash uchun to'langan pulni qaytarishga haqli.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>4.3. O'zaro majburiyatlar lozim darajada bajarilmagan taqdirda, tomonlar amaldagi qonun hujjatlariga
                muvofiq javobgar bo'ladilar.
            </span>
        </div>
    </div>
    <br>
    <div class="head" style="margin-top: 15px;">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <h3 class="number">5. Fors-major holatlari</h3>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>5.1. Tomonlarning hech biri Shartnoma bo'yicha o'z majburiyatlarini to'liq yoki qisman
                bajarmaganlik uchun javobgar bo'lmaydi, agar bu muvaffaqiyatsizlik suv toshqini, yong'in,
                zilzila, transport halokati, ish tashlashlar, harbiy holat, shuningdek, imzolangandan keyin yuzaga
                kelgan urush va harbiy harakatlar natijasida yuzaga kelgan bo'lsa. ushbu Shartnoma.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>5.2. Agar yuqorida ko'rsatilgan holatlardan biri ushbu Shartnomaning amal qilish muddati davomida
                bajarilishiga ta'sir qilsa, Shartnoma bo'yicha xizmat ko'rsatish muddati ushbu holatlarning amal
                qilish muddatiga uzaytiriladi.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>5.3. Majburiyatlarini bajarish imkonsiz bo'lib qolgan tomon 5 kun ichida boshqa tomonni yuqorida
                ko'rsatilgan holatlarning boshlanishi, muddati va tugatilish vaqti to'g'risida yozma ravishda
                xabardor qilishi shart.
            </span>
        </div>
    </div>
    <br>
    <div class="head" style="margin-top: 15px;">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <h3 class="number">6. Nizolarni hal qilish</h3>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>6.1. Ushbu Shartnomada nazarda tutilmagan boshqa barcha masalalarda Tomonlar O‘zbekiston
                Respublikasining amaldagi qonunchiligiga amal qiladilar. Ushbu Shartnoma bo'yicha o'z
                majburiyatlarini bajarmaganliklari yoki lozim darajada bajarmaganliklari uchun tomonlar O'zbekiston
                Respublikasi qonunchiligiga muvofiq javobgar bo'ladilar.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>6.2.	Ushbu Shartnoma bo‘yicha Tomonlar o‘rtasida yuzaga kelishi mumkin bo‘lgan barcha nizolar va
                kelishmovchiliklar, agar ular muzokaralar yo‘li bilan hal etilmasa, O‘zbekiston Respublikasi
                qonunchiligiga muvofiq Samarqand shahar hakamlik sudiga yuborilishi mumkin, ularning hal qiluv qarori
                qabul qilingan kun uchun majburiy bo‘ladi. Tomonlar.
            </span>
        </div>
    </div>
    <br>
    <div class="head" style="margin-top: 15px;">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <h3 class="number">7. Maxfiylik.</h3>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>7.1. Tomonlar ushbu Bitim bo'yicha bir-birlariga uzatiladigan har qanday ma'lumotlar tijorat siri
                ekanligini tan oladilar
            </span>
        </div>
    </div>
    <br>
    <div class="head" style="margin-top: 15px;">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <h3 class="number">8. Shartnomaning amal qilish muddati va bekor qilinishi.</h3>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>8.1.	Shartnoma Tomonlar tomonidan imzolangan paytdan boshlab kuchga kiradi va Pudratchi ta'mirlash
                ishlarini bajargunga qadar amal qiladi.
                <br>Tomonlardan hech biri o'z faoliyatini tugatishini e'lon qilmagan taqdirda.
            <br>В случае, если ни одна из Сторон не заявила о его расторжении.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>8.2.	Ushbu Shartnoma tomonlarning kelishuvi bilan bekor qilinishi mumkin. Bunday holda, tugatish
                tashabbuskori Tomon boshqa Tomonga yozma xabar yuboradi, Tomonlar buni 10 (o'n) kalendar kuni
                ichida ko'rib chiqishlari shart.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>8.3. Shartnoma barcha o'zaro majburiyatlar bajarilgandan va Tomonlar o'rtasidagi barcha
                hisob-kitoblar amalga oshirilgandan so'ng bekor qilingan hisoblanadi.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>8.4. Ushbu Shartnoma bir xil yuridik kuchga ega bo'lgan ikki nusxada, har bir Tomon uchun bittadan
                tuzilgan.
            </span>
        </div>
    </div>
    <br>
    <div class="head" style="margin-top: 15px;">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <h3 class="number">9. Yakuniy qoidalar.</h3>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span>9.1.	Tomonlar nomi, bank rekvizitlari, manzillari, telefon raqamlari, elektron pochta manzillari,
                ijroiya organi, Shartnoma bo'yicha mas'ul shaxslar yoki qayta tashkil etish o'zgargan kundan boshlab
                10 ish kunidan kechiktirmay yozma ravishda bir-birlarini xabardor qilishlari shart.
            </span>
        </div>
    </div>
    <div class="head" style="margin-top: 15px;">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <h3 class="number">10. Tomonlarning yuridik manzillari va bank rekvizitlari.</h3>
        </div>
    </div>
    <div style="width: 100%; margin: 0 auto; padding: 20px;">
        <div style="width: 48%; float: left; margin: 0 1%; box-sizing: border-box;">
            <h4 style="text-align: center; margin-bottom: 15px;">Mijoz</h4>
            <div>F.I.SH: {{ $contract->contragent?->name }}</div>
            <br>
            <div>Manzil: {{ $contract->contragent?->address }}</div>
            <br>
            <div>Imzo: _______________________________</div>
            <br>
            <div>Telefon raqami: {{ $contract->contragent?->phone }}</div>
            <br>
            <div>Elektr hisoblagichining seriya raqami: {{ $contract->repair->device->factory_number }}</div>
            <br>
            <div>Model: {{ $contract->repair->device->model }}</div>
            <br>
            <div>Kamchiliklar: {{ $contract->repair?->defect }}</div>
        </div>
        <div style="width: 48%; float: left; margin: 0 1%; box-sizing: border-box;">
            <h4 style="text-align: center; margin-bottom: 15px;">Ijrochi</h4>
            <div>{{ $contract->accountNumber->company->name }}</div>
            <br>
            <div>Manzil: {{ $contract->accountNumber->company->address }}</div>
            <br>
            <div>Hisob: {{ $contract->accountNumber?->account_number }}</div>
            <br>
            <div>Bank: {{ $contract->accountNumber?->bank_name  }}</div>
            <br>
            <div>MFO: {{ $contract->accountNumber?->mfo }}</div>
            <br>
            <div>INN: {{ $contract->accountNumber?->director_tin }}</div>
            <br>
            <div>OKED: {{ $contract->accountNumber?->oked }}</div>
            <br>
            <div>Telefon raqami: {{ $contract->accountNumber?->phone }}</div>
            <br>
            <div>Direktor: {{ $contract->accountNumber?->director_name }}</div>
        </div>
        <div style="clear: both;"></div>
    </div>
</div>
</body>
</html>
