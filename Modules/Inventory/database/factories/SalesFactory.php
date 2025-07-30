<?php

namespace Modules\Inventory\database\factories;

use Modules\Inventory\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\Item;

class SalesFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = Sale::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        // warehouse_id
        $warehouse = Warehouse::inRandomOrder()->first();

        // item_id (Item)
        $item = Item::inRandomOrder()->first();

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

