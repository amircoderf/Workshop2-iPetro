<?php

namespace Database\Seeders;

//use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Equipment;

class EquipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Equipment::create([
            'tag_no' => 'R-001',
            'description' => 'Reactor',
            'dosh_reg_no' => 'MK PMT 1001',
            'plant_id' => 1,
        ]);

        Equipment::create([
            'tag_no' => 'V-002',
            'description' => 'Separator Vessel',
            'dosh_reg_no' => 'MK PMT 1002',
            'plant_id' => 1,
        ]);

        Equipment::create([
            'tag_no' => 'T-003',
            'description' => 'Storage Tank',
            'dosh_reg_no' => 'MK PMT 1003',
            'plant_id' => 2,
        ]);
    }
}
