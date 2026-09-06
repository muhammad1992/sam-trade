<?php

namespace Modules\Trade\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Trade\Models\StockConfirmation;

class StockConfirmationFactory extends Factory
{
    protected $model = StockConfirmation::class;

    public function definition(): array
    {
        return [
            'request_key' => (string) Str::uuid(),
            'payload_hash' => hash('sha256', 'fixture'),
            'created_by' => User::factory(),
            'confirmed_at' => now(),
        ];
    }
}
