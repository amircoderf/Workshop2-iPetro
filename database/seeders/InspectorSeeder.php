<?php

namespace Database\Seeders;

//use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Inspectors;

class InspectorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Inspectors::create([
            'full_name' => 'Ahmad bin Zaki',
            'email' => 'ahmad@gmail.com',
            'password' => bcrypt('password123'),
            'qualification' => 'Certified Safety Inspector',
        ]);
    }
}
