<?php
// database/seeders/DatabaseSeeder.php
namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            PlantSeeder::class,
            EquipmentSeeder::class,
            FindingSeeder::class,
            RecommendationSeeder::class,
            AdminUserSeeder::class,
            RejectionReasonSeeder::class,
        ]);
    }
}