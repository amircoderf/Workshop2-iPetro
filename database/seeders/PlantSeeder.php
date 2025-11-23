<?php

namespace Database\Seeders;

use App\Models\Plant;
use Illuminate\Database\Seeder;

class PlantSeeder extends Seeder
{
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
