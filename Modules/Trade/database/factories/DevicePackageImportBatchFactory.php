<?php

namespace Modules\Trade\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Trade\Models\DevicePackageImportBatch;

class DevicePackageImportBatchFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = DevicePackageImportBatch::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'import_key' => fake()->sha256(),
            'batch_number' => 1,
            'user_id' => User::factory(),
            'result' => ['processed' => 0, 'moved' => 0, 'attached' => 0, 'failed' => 0, 'skipped' => 0, 'issues' => []],
        ];
    }
}
