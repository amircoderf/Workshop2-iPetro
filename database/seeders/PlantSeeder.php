<?php

namespace Database\Seeders;

use App\Models\Plant;
use Illuminate\Database\Seeder;

class PlantSeeder extends Seeder
{
    public function run(): void
    {
        $plants = [
            [
                'name' => 'Plant 1',
                'location' => 'Building A, Zone 3',
                'address' => 'Johor Bahru Industrial Area, Johor',
                'description' => null,
            ],
            [
                'name' => 'Plant A',
                'location' => 'Building A, Zone 2',
                'address' => 'Kuantan Petrochemical Complex, Terengganu',
                'description' => 'Plant A',
            ],
        ];

        foreach ($plants as $plant) {
            Plant::create($plant);
        }
    }
}
