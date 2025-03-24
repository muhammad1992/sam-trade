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
        <div class="headtext2" style="text-align: center; font-size: 15px; font-weight: bold">SHARTNOMA №{{ $contract->number}}</div>
        <div class="headtext2" style="text-align: center; font-size: 15px; font-weight: bold">TA'MIRLASH VA TEXNIK XIZMATLARI</div>
    </div>
    <br>
    <div style="width: 100%; position: relative;">
        <div style="float: left; text-align: left; width: 50%; font-size: 12.5px;">Samarqand shaxar</div>
        <div style="float: right; text-align: right; width: 50%; font-size: 12.5px;">
            «{{ \Carbon\Carbon::parse($contract->date)->translatedFormat('d') }}» {{ \Carbon\Carbon::parse($contract->date)->translatedFormat('F') }}
            {{ $contract->date->format('Y') }} yil
        </div>
        <div style="clear: both;"></div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">{{ $contract->contragent->name }} bundan keyin “Buyurtmachi” deb yuritiladi va direktor J.A.
                Xalimov vakili bo‘lgan “Sam Elektrohisoblagich” MChJ, bundan keyin “Pudratchi” deb yuritiladi, boshqa
                tomondan, har biri alohida-alohida Nizom asosida ish yuritadi. Tomon sifatida ushbu Shartnomani
                quyidagi hollarda tuzdilar:
            </span>
        </div>
    </div>
    <br>
    <div class="head" >
        <div class="headtext2" style="margin: auto; text-align: center; font-size: 12.5px; font-weight: bold">1. Shartnoma mavzusi.</div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">1.1.	Pudratchi Buyurtmachi tomonidan taqdim etilgan Xitoyning "Shenzhen Kaifa Technology (Chengdu)
                Co., Ltd" zavodida ishlab chiqarilgan elektr energiyasi hisoblagichlariga texnik xizmat ko'rsatish va
                ta'mirlash bo'yicha ishlarni bajarish (xizmat ko'rsatish) majburiyatini oladi (keyingi o'rinlarda
                uskunalar).
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">1.2. Buyurtmachi Pudratchining ish haqini ta'mirlash sanasida amaldagi tariflar bo'yicha to'lash majburiyatini oladi.</span>
        </div>
    </div>
    <br>
    <div class="head" >
        <div class="headtext2" style="margin: auto; text-align: center; font-weight: bold; font-size: 12.5px">2.Tomonlar o'rtasidagi munosabatlar.</div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">2.1. Ushbu Bitim ishtirokchisi boshqa Tomonning mulkini tasarruf etish huquqiga ega emas.</span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">2.2. Ushbu Shartnoma Tomonlar o'rtasida yoki uchinchi shaxslar bilan tuzilgan boshqa Shartnomalar
                bo'yicha o'z majburiyatlarini bajarishlariga to'sqinlik qila olmayd.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">2.3. Tomonlar bir-birlarining uchinchi shaxslar bilan qilgan biznes operatsiyalari uchun javobgar emaslar.</span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">2.4. Pudratchi, agar uskunani ta'mirlash va texnik xizmat ko'rsatish vaqtida muayyan turdagi
                ishlarni bajarish uchun texnik imkoniyatga ega bo'lmasa, ishni bajarish uchun uchinchi shaxslarni
                jalb qilish huquqiga ega. Bu kelishilgan narxga ta'sir qilmaydi.
            </span>
        </div>
    </div>
    <br>
    <div class="head" >
        <div class="headtext2" style="margin: auto; text-align: center; font-size: 12.5px; font-weight: bold">
            3. Xizmat ko'rsatish tartibi, shartlari va to'lov tartibi.
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.1. Buyurtmachi uskunani ta'mirlashga topshirganda, Buyurtmachi mahalliy elektr tarmog'i kompaniyasi
                tomonidan tuzilgan Hisoblagichni olib tashlash to'g'risidagi guvohnomani taqdim etishi kerak, unda
                hisoblagich olib tashlangan joyning manzili va hisoblagichning oxirgi ko'rsatkichi (agar u displeyda
                ko'rsatilsa) ko'rsatilgan.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.2. Bunday holda, Pudratchi pullik diagnostika o'tkazishga majburdir. Diagnostika muddati 3 ish kunidan oshmaydi
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.3. Keyindiagnostika o'tkazgan holda, Pudratchi Buyurtmachini ta'mirlash imkoniyati, ta'mirlash
                muddati va narxi to'g'risida xabardor qilishi shart.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.4. Agar ta'mirlash kelishilgan bo'lsa, Pudratchi to'lov uchun schyot-faktura beradi va agar ehtiyot
                qismlarga buyurtma berish talab qilinmasa, ishni 15 ish kunidan ko'p bo'lmagan muddatda bajarish
                majburiyatini oladi. Buyurtmachi schyot-fakturani olgandan keyin 3 ish kuni ichida to'lash majburiyatini
                oladi.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.5. Agar siz boshqa shahar/mintaqa/mamlakatdan ehtiyot qismlarga buyurtma berishingiz kerak
                bo'lsa, vaqt qo'shimcha ravishda kelishib olinadi.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.6. Ish tugagandan so'ng, Buyurtmachi ta'mirlangan uskunani va tegishli hujjatlarni (bajarilgan ish
                sertifikati, kafolat talon, schyot-faktura) o'zini o'zi olib ketish yo'li bilan oladi.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.7. Ushbu Shartnoma bo'yicha ishlarning narxi Pudratchi tomonidan ushbu Shartnoma tuzilgan paytda
                amalda bo'lgan standart chakana narx asosida belgilanadi.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.8.	Ish va ehtiyot qismlar uchun to'lov naqd pulda yoki bank kartasi orqali Pudratchining bank
                hisob raqamiga to'lov uchun schyot-fakturani olgandan keyin 3 ish kuni ichida amalga oshiriladi.
                Ishlar ta'mirlash ishlarini va ehtiyot qismlar narxini 100% oldindan to'lash asosida amalga oshiriladi.
            </span>
        </div>
    </div>
    <br>
    <div class="head" >
        <div class="headtext2" style="margin: auto; text-align: center; font-weight: bold; font-size: 12.5px">
            4. Kafolat majburiyatlari. Mas'uliyat.
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">4.1. Pudratchi ta'mirlangan uskunaning 3 (uch) oy davomida ishlashiga kafolat beradi. Kafolat muddati
                davomida hisoblagichda nosozliklar aniqlansa, uskunaning muhrlari buzilmagan holda Pudratchiga qaytariladi.
            Pudratchi ekspluatatsion hujjatlar talablarini buzgan holda o'rnatilgan, ekspluatatsiya qilingan, tashilgan va saqlangan va mexanik shikastlangan uskunalar uchun javobgar emas.
            Kafolatlar quyidagi hollarda qo'llanilmaydi:
            - 275V dan yuqori tarmoq kuchlanishini ta'minlash;
            - terminal qutisi va/yoki hisoblagich korpusining yonishi.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">4.2. Agar ta'mirlangan asbob-uskunalar Pudratchining aybi bilan ishlamay qolsa, Pudratchi, agar
                ehtiyot qismlarga buyurtma berish talab qilinmasa, ushbu uskunani olgan kundan boshlab 5 kun ichida
                nosoz uskunani ta'mirlash majburiyatini oladi. Agar ehtiyot qismlarga buyurtma berish kerak bo'lsa,
                shartlar qo'shimcha ravishda kelishib olinadi. Agar siz kafolatli ta'mirlash shartlariga rozi
                bo'lmasangiz, Buyurtmachi ta'mirlash uchun to'langan pulni qaytarishga haqli.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">4.3. O'zaro majburiyatlar lozim darajada bajarilmagan taqdirda, tomonlar amaldagi qonun hujjatlariga
                muvofiq javobgar bo'ladilar.
            </span>
        </div>
    </div>
    <br>
    <div class="head" >
        <div class="headtext2" style="margin: auto; text-align: center; font-size: 12.5px; font-weight: bold">
            5. Fors-major holatlari
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">5.1. Tomonlarning hech biri Shartnoma bo'yicha o'z majburiyatlarini to'liq yoki qisman
                bajarmaganlik uchun javobgar bo'lmaydi, agar bu muvaffaqiyatsizlik suv toshqini, yong'in,
                zilzila, transport halokati, ish tashlashlar, harbiy holat, shuningdek, imzolangandan keyin yuzaga
                kelgan urush va harbiy harakatlar natijasida yuzaga kelgan bo'lsa. ushbu Shartnoma.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">5.2. Agar yuqorida ko'rsatilgan holatlardan biri ushbu Shartnomaning amal qilish muddati davomida
                bajarilishiga ta'sir qilsa, Shartnoma bo'yicha xizmat ko'rsatish muddati ushbu holatlarning amal
                qilish muddatiga uzaytiriladi.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">5.3. Majburiyatlarini bajarish imkonsiz bo'lib qolgan tomon 5 kun ichida boshqa tomonni yuqorida
                ko'rsatilgan holatlarning boshlanishi, muddati va tugatilish vaqti to'g'risida yozma ravishda
                xabardor qilishi shart.
            </span>
        </div>
    </div>
    <br>
    <div class="head" >
        <div class="headtext2" style="margin: auto; text-align: center; font-weight: bold; font-size: 12.5px">
            6. Nizolarni hal qilish
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">6.1. Ushbu Shartnomada nazarda tutilmagan boshqa barcha masalalarda Tomonlar O‘zbekiston
                Respublikasining amaldagi qonunchiligiga amal qiladilar. Ushbu Shartnoma bo'yicha o'z
                majburiyatlarini bajarmaganliklari yoki lozim darajada bajarmaganliklari uchun tomonlar O'zbekiston
                Respublikasi qonunchiligiga muvofiq javobgar bo'ladilar.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">6.2.	Ushbu Shartnoma bo‘yicha Tomonlar o‘rtasida yuzaga kelishi mumkin bo‘lgan barcha nizolar va
                kelishmovchiliklar, agar ular muzokaralar yo‘li bilan hal etilmasa, O‘zbekiston Respublikasi
                qonunchiligiga muvofiq Samarqand shahar hakamlik sudiga yuborilishi mumkin, ularning hal qiluv qarori
                qabul qilingan kun uchun majburiy bo‘ladi. Tomonlar.
            </span>
        </div>
    </div>
    <br>
    <div class="head" >
        <div class="headtext2" style="margin: auto; text-align: center; font-size: 12.5px; font-weight: bold">
            7. Maxfiylik.
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">7.1. Tomonlar ushbu Bitim bo'yicha bir-birlariga uzatiladigan har qanday ma'lumotlar tijorat siri
                ekanligini tan oladilar
            </span>
        </div>
    </div>
    <br>
    <div class="head" >
        <div class="headtext2" style="margin: auto; text-align: center; font-weight: bold; font-size: 12.5px">
            8. Shartnomaning amal qilish muddati va bekor qilinishi.
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">8.1.	Shartnoma Tomonlar tomonidan imzolangan paytdan boshlab kuchga kiradi va Pudratchi ta'mirlash
                ishlarini bajargunga qadar amal qiladi.
                Tomonlardan hech biri o'z faoliyatini tugatishini e'lon qilmagan taqdirda.
            В случае, если ни одна из Сторон не заявила о его расторжении.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">8.2.	Ushbu Shartnoma tomonlarning kelishuvi bilan bekor qilinishi mumkin. Bunday holda, tugatish
                tashabbuskori Tomon boshqa Tomonga yozma xabar yuboradi, Tomonlar buni 10 (o'n) kalendar kuni
                ichida ko'rib chiqishlari shart.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">8.3. Shartnoma barcha o'zaro majburiyatlar bajarilgandan va Tomonlar o'rtasidagi barcha
                hisob-kitoblar amalga oshirilgandan so'ng bekor qilingan hisoblanadi.
            </span>
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">8.4. Ushbu Shartnoma bir xil yuridik kuchga ega bo'lgan ikki nusxada, har bir Tomon uchun bittadan
                tuzilgan.
            </span>
        </div>
    </div>
    <br>
    <div class="head" >
        <div class="headtext2" style="margin: auto; text-align: center; font-size: 12.5px; font-weight: bold">
            9. Yakuniy qoidalar.
        </div>
    </div>

    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">9.1.	Tomonlar nomi, bank rekvizitlari, manzillari, telefon raqamlari, elektron pochta manzillari,
                ijroiya organi, Shartnoma bo'yicha mas'ul shaxslar yoki qayta tashkil etish o'zgargan kundan boshlab
                10 ish kunidan kechiktirmay yozma ravishda bir-birlarini xabardor qilishlari shart.
            </span>
        </div>
    </div>
    <br>
    <div class="head" >
        <div class="headtext2" style="margin: auto; text-align: center; font-weight: bold; font-size: 12.5px">
            10. Tomonlarning yuridik manzillari va bank rekvizitlari.
        </div>
    </div>
    <div style="width: 100%; margin: 0 auto; padding: 20px;">
        <div style="width: 48%; float: left; margin: 0 1%; box-sizing: border-box;">
            <div style="text-align: center; margin-bottom: 15px; font-size: 12.5px; font-weight: bold">Mijoz</div>
            <div style="font-size: 12.5px; text-align: justify">F.I.SH: {{ $contract->contragent?->name }}</div>
            <div style="font-size: 12.5px; text-align: justify">Manzil: {{ $contract->contragent?->address }}</div>
            <div style="font-size: 12.5px; text-align: justify">Imzo: _______________________________</div>
            <div style="font-size: 12.5px; text-align: justify">Telefon raqami: {{ $contract->contragent?->phone }}</div>
            <div style="font-size: 12.5px; text-align: justify">Hisoblagichining zavod raqami: {{ $contract->repair->device->factory_number }}</div>
            <div style="font-size: 12.5px; text-align: justify">Model: {{ $contract->repair->device->model->name }}</div>
            <br>
            <br>
            <div style="font-size: 12.5px; text-align: justify">Kamchiliklar: {{ implode(', ', $contract->repair?->defect??[]) }}</div>
        </div>
        <div style="width: 48%; float: left; margin: 0 1%; box-sizing: border-box;">
            <div style="text-align: center; margin-bottom: 15px; font-size: 12.5px; font-weight: bold">Ijrochi</div>
            <div style="font-size: 12.5px; text-align: justify">{{ $contract->accountNumber->company->name }}</div>
            <div style="font-size: 12.5px; text-align: justify">Manzil: {{ $contract->accountNumber->company->address }}</div>
            <div style="font-size: 12.5px; text-align: justify">Hisob: {{ $contract->accountNumber?->account_number }}</div>
            <div style="font-size: 12.5px; text-align: justify">Bank: {{ $contract->accountNumber?->bank_name  }}</div>
            <div style="font-size: 12.5px; text-align: justify">MFO: {{ $contract->accountNumber?->mfo }}</div>
            <div style="font-size: 12.5px; text-align: justify">INN: {{ $contract->accountNumber?->director_tin }}</div>
            <div style="font-size: 12.5px; text-align: justify">OKED: {{ $contract->accountNumber?->oked }}</div>
            <div style="font-size: 12.5px; text-align: justify">Telefon raqami: {{ $contract->accountNumber?->phone }}</div>
            <div style="font-size: 12.5px; text-align: justify">Direktor: {{ $contract->accountNumber?->director_name }}</div>
        </div>
        <div style="clear: both;"></div>
    </div>
</div>
</body>
</html>
