<?php

namespace Database\Seeders;

//use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Manager;

class ManagerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Manager::create([
            'full_name' => 'Siti Nurhaliza',
            'email' => 'nurhaliza123@gmail.com',
            'password' => bcrypt('password123'),
        ]);
    }
}
