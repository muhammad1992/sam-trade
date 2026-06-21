<?php

use App\Models\User;
use Modules\Cash\Models\Currency;
use Modules\Trade\Models\Good;
use Spatie\Permission\Models\Role;

if (! function_exists('mobileRoles')) {
    /**
     * Mobil testlar uchun rollarni yaratish.
     */
    function mobileRoles(): void
    {
        foreach (['storekeeper', 'director', 'seller', 'admin', 'operator'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}

if (! function_exists('mobileUser')) {
    /**
     * Berilgan rolga ega foydalanuvchi yaratish (parol: "secret").
     */
    function mobileUser(string $role = 'storekeeper'): User
    {
        mobileRoles();

        $user = User::factory()->create([
            'username' => 'user_'.$role.'_'.uniqid(),
            'password' => 'secret',
        ]);

        $user->assignRole($role);

        return $user;
    }
}

if (! function_exists('mobileGood')) {
    /**
     * Tovar (Good) yaratish — factory nomi modul tashqarisida hal bo'lmagani uchun to'g'ridan-to'g'ri.
     *
     * @param  array<string, mixed>  $attributes
     */
    function mobileGood(array $attributes = []): Good
    {
        mobileCurrency();

        return Good::create(array_merge([
            'name' => 'Товар '.uniqid(),
            'sort_order' => 0,
            'cost' => 1000,
            'price' => 2000,
            'status' => true,
        ], $attributes));
    }
}

if (! function_exists('mobileCurrency')) {
    /**
     * Order standart valyutasi (UZS, id=1) — FK uchun zarur.
     */
    function mobileCurrency(): void
    {
        if (Currency::find(Currency::UZS_ID)) {
            return;
        }

        $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
        $currency->id = Currency::UZS_ID;
        $currency->save();
    }
}
