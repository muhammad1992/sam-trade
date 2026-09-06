---
status: accepted
---

# Qurilma statusini o'tkazishda joriy holatni boshlang'ich asos qilish

Yangi status xizmatiga o'tishda mavjud `devices.status` boshlang'ich holat sifatida saqlanadi; eski hujjatlar bilan ziddiyatlar alohida ko'rib chiqiladi. Bu boshlang'ich holat xodim bajargan yangi mavjudlik tasdig'i emas, eski tizimdan olingan holat sifatida qayd etiladi. Qaror foydalanuvchining Q20 javobi bilan tasdiqlangan.

## Ko'rib chiqilgan variantlar

- **Joriy statusni saqlash — tanlandi.** Eski tizimda hujjatsiz status yozish yo'llari mavjud; tarix barcha joriy holatlarni to'liq izohlamaydi. Mavjud holatni saqlash o'tkazish paytida mavjudlikni kutilmaganda o'zgartirmaydi, ammo ziddiyatlarni alohida tekshirishni talab qiladi.
- **Eski hujjatlardan qayta hisoblashni ustun qo'yish — rad etildi.** Eski hisob tarixiy sotuvni keyingi mavjudlikdan ustun qo'yishi yoki kirimsiz mavjud qurilmani Pendingga tushirishi mumkin; hujjatlarning to'liq emasligini joriy statusning xatosi deb qabul qilib bo'lmaydi.

## Oqibatlar

- O'tkazish statusni yoki `warehouse_balances.amount`ni o'zgartirmaydi; ziddiyatli yozuvlar avtomatik tuzatilmaydi.
- Boshlang'ich holat bir marta qayd etiladi. O'tkazishni takrorlash yangi amallar natijasini eski holat bilan bosib ketmasligi kerak.
- Yangi qayta hisoblash boshlang'ich holat va yangi amallar tarixini tan olishi kerak; eski hujjatlarning o'zi bilan joriy statusni qayta yozish yetarli emas.
