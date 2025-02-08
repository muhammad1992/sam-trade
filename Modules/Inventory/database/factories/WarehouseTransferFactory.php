<?php

namespace Modules\Inventory\database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseTransfer;
use Modules\Repair\Models\DevicePart;

class WarehouseTransferFactory extends Factory
{
    protected $model = WarehouseTransfer::class;

    public function definition(): array
    {
        //from_warehouse_id
        $fromWarehouse = Warehouse::inRandomOrder()->first();

        //to_warehouse_id
        $toWarehouse = Warehouse::inRandomOrder()->whereNot('id', $fromWarehouse->id)->first();

        //item_id
        $item = DevicePart::inRandomOrder()->first();

        return [
            'date' => $this->faker->date(),
            'amount' => $this->faker->numberBetween(1, 10),
            'note' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'from_warehouse_id' => $fromWarehouse->id,
            'to_warehouse_id' => $toWarehouse->id,
            'item_id' => $item->id,
        ];
    }
}
