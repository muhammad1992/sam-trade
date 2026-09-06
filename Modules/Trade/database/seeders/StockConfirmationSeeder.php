<?php

namespace Modules\Trade\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Trade\Models\Device;
use Modules\Trade\Services\StockConfirmationService;
use RuntimeException;

class StockConfirmationSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('testing')) {
            throw new RuntimeException('Physical confirmations must be created by an actual scan. This fixture seeder is for tests only.');
        }

        $device = Device::factory()->create();
        app(StockConfirmationService::class)->save([
            'request_key' => (string) Str::uuid(),
            'barcodes' => [$device->barcode],
        ], User::factory()->create());
    }
}
