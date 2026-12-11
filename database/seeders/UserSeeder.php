<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin user
        $admin = User::updateOrCreate(
            ['email' => 'admin@triply.id'],
            [
                'name' => 'Administrator Triply',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        $admin->is_admin = true;
        $admin->save();

        // Regular demo users
        $traveler = User::updateOrCreate(
            ['email' => 'traveler@triply.id'],
            [
                'name' => 'Budi Petualang',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        $traveler->is_admin = false;
        $traveler->save();

        $demo = User::updateOrCreate(
            ['email' => 'demo@triply.id'],
            [
                'name' => 'Siti Traveler',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $demo->is_admin = false;
        $demo->save();
    }
}
