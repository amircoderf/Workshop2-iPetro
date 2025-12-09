<?php

namespace Database\Seeders;

//use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Inspection;

class InspectionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Inspection::create([
            'report_date' => '2025-06-15',
            'due_date' => '2026-06-30',
            'inspector_id' => 1,
            'manager_id' => 1,
            'equipment_id' => 1,
            'report_no' => 'PLANT1/VI/R001/TA2025',
            'report_status' => 'Pending',
        ]);
    }
}
