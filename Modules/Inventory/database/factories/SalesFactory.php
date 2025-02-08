<?php

namespace Modules\Inventory\database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Inventory\Models\Warehouse;
use Modules\Repair\Models\DevicePart;

class SalesFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = \Modules\Inventory\Models\Sales::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        // warehouse_id
        $warehouse = Warehouse::inRandomOrder()->first();

        // item_id (DevicePart)
        $item = DevicePart::inRandomOrder()->first();

        return [
            'date' => $this->faker->date(),
            'amount' => $this->faker->randomFloat(0, 1, 100),
            'price' => $this->faker->randomFloat(2, 1, 1000),
            'note' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'warehouse_id' => $warehouse->id,
            'item_id' => $item->id,
        ];
    }
}

