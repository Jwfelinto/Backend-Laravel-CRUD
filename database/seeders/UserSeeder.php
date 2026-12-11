<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'jwfelinto@gmail.com'],
            [
                'name' => 'Jonathan Felinto',
                'password' => Hash::make('@77SolarEnergy'),
                'email_verified_at' => now(),
                'remember_token' => Str::random(10),
            ]
        );

        // is_admin is not mass-assignable, so the role is set explicitly.
        $admin->forceFill(['is_admin' => true])->save();
    }
}
