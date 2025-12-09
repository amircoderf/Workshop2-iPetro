<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create default admin user
        User::updateOrCreate(
            ['email' => 'admin@inspection.com'],
            [
                'name' => 'System Administrator',
                'role' => 'admin',
                'password' => Hash::make('admin123'),
                'qualification' => null,
            ]
        );

        $this->command->info('Admin user created successfully!');
        $this->command->info('Email: admin@inspection.com');
        $this->command->info('Password: admin123');
        $this->command->warn('Please change the password after first login!');
    }
}
