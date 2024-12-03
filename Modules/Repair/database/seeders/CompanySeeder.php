<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        \Modules\Repair\Models\Company::factory(10)->create();
    }
}
