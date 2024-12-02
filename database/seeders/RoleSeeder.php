<?php

namespace Database\Seeders;

use App\Enums\RolesEnum;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $roles = RolesEnum::getAllAsOptions();

        foreach ($roles as $role => $roleLabel) {
            Role::firstOrCreate([
                'name' => $role,
            ], [
                'guard_name' => 'web',
            ]);
        }
    }
}
