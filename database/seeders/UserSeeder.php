<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Manager User',
            'email' => 'manager@example.com',
            'password' => Hash::make('password'),
            'role' => 'manager',
        ]);

        User::create([
            'name' => 'Ahmad bin Abu',
            'email' => 'ahmad@example.com',
            'password' => Hash::make('password'),
            'role' => 'inspector',
            'qualification' => 'API 510 Certified',
        ]);

        User::create([
            'name' => 'Inspector Two',
            'email' => 'inspector2@example.com',
            'password' => Hash::make('password'),
            'role' => 'inspector',
            'qualification' => 'API 570 Certified',
        ]);
    }
}