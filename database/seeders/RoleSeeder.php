<?php

namespace Database\Seeders;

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
        if (app()->environment('local')) {

            Role::updateOrCreate([
                'id' => 1,
                'name' => 'super_admin',
            ], [
                'guard_name' => 'web',
            ]);

            Role::updateOrCreate([
                'id' => 2,
                'name' => 'admin',
            ], [
                'guard_name' => 'web',
            ]);

            Role::updateOrCreate([
                'id' => 3,
                'name' => 'director',
            ], [
                'guard_name' => 'web',
            ]);

            Role::updateOrCreate([
                'id' => 4,
                'name' => 'comparator',
            ], [
                'guard_name' => 'web',
            ]);

        } else {
            Role::firstOrCreate([
                'id' => 1,
                'name' => 'super_admin',
            ], [
                'guard_name' => 'web',
            ]);

            Role::firstOrCreate([
                'id' => 2,
                'name' => 'admin',
            ], [
                'guard_name' => 'web',
            ]);

            Role::firstOrCreate([
                'id' => 3,
                'name' => 'director',
            ], [
                'guard_name' => 'web',
            ]);

            Role::firstOrCreate([
                'id' => 4,
                'name' => 'comparator',
            ], [
                'guard_name' => 'web',
            ]);
        }
    }
}
