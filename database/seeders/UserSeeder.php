<?php

namespace Database\Seeders;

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
        if (app()->environment('local')) {

            $user = User::updateOrCreate([
                'username' => 'superadmin',
            ], [
                'name' => 'Super Admin',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('super_admin');

            $user = User::updateOrCreate([
                'username' => 'admin',
            ], [
                'name' => 'Admin',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('admin');

        } else {
            $user = User::firstOrCreate([
                'username' => 'superadmin',
            ], [
                'name' => 'Super Admin',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('super_admin');

            $user = User::firstOrCreate([
                'username' => 'admin',
            ], [
                'name' => 'Admin',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('admin');

        }
    }
}
