<?php

namespace Database\Seeders;

use App\Enums\RolesEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $roles = RolesEnum::getAllAsOptions();

        if (app()->environment('local')) {

            foreach ($roles as $role => $roleLabel) {

                $user = User::updateOrCreate([
                    'username' => $role,
                ], [
                    'name' => $roleLabel,
                    'password' => Hash::make('123'),
                ]);

                $user->assignRole($role);
            }

        } else {

            foreach ($roles as $role => $roleLabel) {

                $user = User::firstOrCreate([
                    'username' => $role,
                ], [
                    'name' => $roleLabel,
                    'password' => Hash::make('123'),
                ]);

                $user->assignRole($role);
            }
        }
    }
}
