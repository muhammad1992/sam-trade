<?php

use App\Models\User;
use Modules\Cash\Models\Currency;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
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

if (! function_exists('mobileStockDevice')) {
    /**
     * Skladdagi (default `InStock`) qurilma yaratish — sotuv testlari uchun.
     */
    function mobileStockDevice(int $modelId, string $barcode, ?DeviceStatusEnum $status = null): Device
    {
        return Device::create([
            'barcode' => $barcode,
            'factory_number' => $barcode,
            'model_id' => $modelId,
            'status' => $status ?? DeviceStatusEnum::InStock,
        ]);
    }
}

if (! function_exists('mobileCurrency')) {
    /**
     * Valyutalarni (UZS=1, USD=2) yaratish — FK va narx konvertatsiyasi uchun.
     */
    function mobileCurrency(): void
    {
        $currencies = [
            Currency::UZS_ID => 'UZS',
            Currency::USD_ID => 'USD',
        ];

        foreach ($currencies as $id => $code) {
            if (Currency::find($id)) {
                continue;
            }

            $currency = new Currency(['name' => $code, 'code' => $code]);
            $currency->id = $id;
            $currency->save();
        }
    }
}
