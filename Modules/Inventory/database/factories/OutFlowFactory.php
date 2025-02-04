<?php

namespace Modules\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Inventory\Models\OutFlow;
use Modules\Inventory\Models\Warehouse;
use Modules\Repair\Models\DevicePart;

class OutFlowFactory extends Factory
{
    protected $model = OutFlow::class;

    public function definition(): array
    {
        // Get random warehouse and item
        $warehouse = Warehouse::inRandomOrder()->first();
        $item = DevicePart::inRandomOrder()->first();

        return [
            'date' => $this->faker->date(),
            'amount' => $this->faker->numberBetween(1, 10),
            'note' => $this->faker->sentence(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'warehouse_id' => $warehouse->id ?? Warehouse::factory(),
            'item_id' => $item->id ?? DevicePart::factory(),
        ];
    }
} 