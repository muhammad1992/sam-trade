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
        if (app()->environment('production')) {

            $roles = [
                RolesEnum::ADMIN->value => RolesEnum::ADMIN->label()
            ];

            foreach ($roles as $role => $roleLabel) {

                $user = User::firstOrCreate([
                    'username' => $role,
                ], [
                    'name' => $roleLabel,
                    'password' => Hash::make('123'),
                ]);

                $user->assignRole($role);
            }

        } else {
            $roles = RolesEnum::getAllAsOptions();

            foreach ($roles as $role => $roleLabel) {

                $user = User::updateOrCreate([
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
