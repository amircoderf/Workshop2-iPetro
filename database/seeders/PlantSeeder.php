<?php

namespace Database\Seeders;

//use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Plant;

class PlantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Plant::create([
            'name' => 'Plant 1',
            'location' => 'Main Processing Unit',
        ]);

        Plant::create([
            'name' => 'Plant 2',
            'location' => 'Secondary Processing Unit',
        ]);
    }
}
