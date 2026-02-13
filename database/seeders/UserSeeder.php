<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Główny użytkownik testowy
        User::create([
            'name' => 'Test User',
            'email' => 'test@summly.local',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        // Admin (opcjonalnie)
        User::create([
            'name' => 'Admin',
            'email' => 'admin@summly.local',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        // Dodatkowi użytkownicy
        User::factory()->count(3)->create();
    }
}