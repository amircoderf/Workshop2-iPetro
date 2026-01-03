<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RejectionReason;

class RejectionReasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reasons = [
            'Photos are unclear, blurry, or too dark',
            'Findings description does not match the photo evidence',
            'Missing required close-up shots or specific angles',
            'Incorrect equipment tag number visible',
            'Report is incomplete (missing required fields)',
        ];

        foreach ($reasons as $reason) {
            RejectionReason::firstOrCreate(['reason' => $reason]);
        }
    }
}
