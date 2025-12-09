<?php

namespace Database\Seeders;

//use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Photo_report;

class PhotoReportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Photo_report::create([
            'inspection_id' => 1,
            //'report_no' => 'RPT-001',
            'finding_id' => 1,
            'recommendation_id' => 1,
            'photo_id' => 1,
        ]);
    }
}
