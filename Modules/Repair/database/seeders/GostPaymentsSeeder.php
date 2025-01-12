<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\GostPayment;

class GostPaymentsSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            1 => 55000,
            2 => 150000,
            3 => 150000,
        ];


        if (app()->environment('production')) {
            //production
            foreach ($data as $device_type_id => $amount) {
                GostPayment::firstOrCreate(
                    ['device_type_id' => $device_type_id],
                    ['amount' => $amount]
                );
            }
        } else {
            //local
            foreach ($data as $device_type_id => $amount) {
                GostPayment::updateOrCreate(
                    ['device_type_id' => $device_type_id],
                    ['amount' => $amount]
                );
            }
        }

    }
}
