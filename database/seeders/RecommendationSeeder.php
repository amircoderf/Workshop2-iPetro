<?php

namespace Database\Seeders;

use App\Models\Recommendation;
use Illuminate\Database\Seeder;

class RecommendationSeeder extends Seeder
{
    public function run(): void
    {
        $recommendations = [
            'Nil.',
            'To be monitored next opportunity.',
            'To perform surface preparation and apply protective coating.',
            'Replace with fluorocarbon coated bolt and nuts.',
            'Recommend immediate repair.',
            'Schedule for detailed inspection in next turnaround.',
            'Continue normal operation with periodic monitoring.',
            'Replace gasket during next maintenance window.',
            'Perform non-destructive testing (NDT) on identified areas.',
            'Clean and recoat affected areas.',
        ];

        foreach ($recommendations as $recommendation) {
            Recommendation::create([
                'description' => $recommendation,
                'is_predefined' => true,
                'is_active' => true,
            ]);
        }
    }
}