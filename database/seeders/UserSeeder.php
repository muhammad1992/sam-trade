<?php

namespace Database\Seeders;

use App\Models\Role;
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
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('super_admin');

            $user = User::updateOrCreate([
                'name' => 'Admin',
                'username' => 'admin',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('admin');

            $user = User::updateOrCreate([
                'name' => 'Director',
                'username' => 'director',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('director');

            $user = User::updateOrCreate([
                'name' => 'Comparator',
                'username' => 'comparator',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('comparator');

        } else {
            $user = User::firstOrCreate([
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('super_admin');

            $user = User::firstOrCreate([
                'name' => 'Admin',
                'username' => 'admin',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('admin');

            $user = User::firstOrCreate([
                'name' => 'Director',
                'username' => 'director',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('director');

            $user = User::firstOrCreate([
                'name' => 'Comparator',
                'username' => 'comparator',
                'password' => Hash::make('123'),
            ]);
            $user->assignRole('comparator');
        }
    }
}
