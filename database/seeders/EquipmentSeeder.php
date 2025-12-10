<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $equipment = [
            // Plant 1 Equipment
            [
                'tag_no' => 'R-001',
                'description' => 'Primary Reactor Vessel',
                'equipment_type' => 'Pressure Vessel',
                'manufacturer' => 'Yokogawa',
                'serial_number' => 'YK-2023-001',
                'status' => 'active',
                'dosh_reg_no' => 'MK PMT 1001',
                'plant_id' => 1,
            ],
            [
                'tag_no' => 'V-001',
                'description' => 'Gas-Liquid Separator',
                'equipment_type' => 'Separator',
                'manufacturer' => 'Mitsubishi Heavy Industries',
                'serial_number' => 'MHI-2022-045',
                'status' => 'active',
                'dosh_reg_no' => 'MK PMT 1002',
                'plant_id' => 1,
            ],
            [
                'tag_no' => 'T-001',
                'description' => 'Feed Storage Tank',
                'equipment_type' => 'Storage Tank',
                'manufacturer' => 'Toyo Engineering',
                'serial_number' => 'TE-2021-089',
                'status' => 'active',
                'dosh_reg_no' => 'MK PMT 1003',
                'plant_id' => 1,
            ],
            [
                'tag_no' => 'E-001',
                'description' => 'Shell & Tube Heat Exchanger',
                'equipment_type' => 'Heat Exchanger',
                'manufacturer' => 'Alfa Laval',
                'serial_number' => 'AL-2023-112',
                'status' => 'active',
                'dosh_reg_no' => 'MK PMT 1004',
                'plant_id' => 1,
            ],

            // Plant 2 Equipment
            [
                'tag_no' => 'R-002',
                'description' => 'Secondary Reactor',
                'equipment_type' => 'Pressure Vessel',
                'manufacturer' => 'Samsung Engineering',
                'serial_number' => 'SE-2022-067',
                'status' => 'active',
                'dosh_reg_no' => 'MK PMT 2001',
                'plant_id' => 2,
            ],
            [
                'tag_no' => 'V-002',
                'description' => 'Three-Phase Separator',
                'equipment_type' => 'Separator',
                'manufacturer' => 'Siemens',
                'serial_number' => 'SI-2023-023',
                'status' => 'standby',
                'dosh_reg_no' => 'MK PMT 2002',
                'plant_id' => 2,
            ],
            [
                'tag_no' => 'T-002',
                'description' => 'Product Storage Tank',
                'equipment_type' => 'Storage Tank',
                'manufacturer' => 'Toyo Engineering',
                'serial_number' => 'TE-2020-156',
                'status' => 'active',
                'dosh_reg_no' => 'MK PMT 2003',
                'plant_id' => 2,
            ],
            [
                'tag_no' => 'P-001',
                'description' => 'Centrifugal Feed Pump',
                'equipment_type' => 'Pump',
                'manufacturer' => 'Grundfos',
                'serial_number' => 'GF-2023-089',
                'status' => 'active',
                'dosh_reg_no' => 'MK PMT 2004',
                'plant_id' => 2,
            ],
        ];

        foreach ($equipment as $item) {
            Equipment::create($item);
        }
    }
}