<?php

namespace Database\Seeders;

//use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Finding;

class FindingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $findings = [
            'Equipment found fully insulated. Insulation noted in serviceable condition with no sign of damage.',
            'Nameplate, PMT number and equipment number found securely intact in its place and legible.',
            'Concrete foundation and skirt observed in satisfactory condition with no sign of anomaly.',
            'Anchor bolts and earthing cable observed securely intact and in satisfactory condition.',
            'Lifting lugs noted in serviceable condition.',
            'Bottom dish head, shell and top dish head observed in good condition with no sign of damage.',
            'All non-insulated attachment nozzles were noted in satisfactory condition.',
            'Bolting systems were found with galvanic corrosion due to dissimilar material.',
            'Internal shell found in satisfactory with no abnormalities. Baffle supports noted securely intact.',
            'Bottom and top dish head observed in satisfactory condition.',
            'All internal attachment and internal nozzles were found securely intact with no visible defect.',
            'Nozzle flange included its gasket seat area found in satisfactory condition.',
            'Flange and cover noted with no sign of anomaly. Gasket seat area was found free any significant damage.',
            'Internal top dish head surface noted with discoloration.',
            'No significant wall loss detected compared to nominal thickness upon testing.',
        ];

        foreach ($findings as $finding) {
            Finding::create([
                'description' => $finding,
                'is_predefined' => true,
                'is_active' => true,
            ]);
        }
    }
}
