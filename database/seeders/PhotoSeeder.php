<?php

namespace Database\Seeders;

//use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Photo;

class PhotoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Photo::create([
            'fileName' => 'reactor1',
            'file_path' => 'images/reactor.jpeg',
            'caption' => 'Reactor 1',
            'date_taken' => '2023-01-15',
            'equipment_id' => 1
        ]);

        // Photo::create([
        //     'fileName' => 'reactor2',
        //     'file_path' => 'images/reactor2.png',
        //     'caption' => 'Reactor 2',
        //     'date_taken' => '2023-01-15',
        //     'equipment_id' => 1
        // ]);

        Photo::create([
            'fileName' => 'reactor3',
            'file_path' => 'images/reactor3.jpg',
            'caption' => 'Reactor 3',
            'date_taken' => '2023-01-15',
            'equipment_id' => 1
        ]);

        Photo::create([
            'fileName' => 'vessel',
            'file_path' => 'images/reactor4.png',
            'caption' => 'Vessel 1',
            'date_taken' => '2023-01-15',
            'equipment_id' => 2
        ]);

        Photo::create([
            'fileName' => 'vessel2',
            'file_path' => 'images/reactor5.png',
            'caption' => 'Vessel 2',
            'date_taken' => '2023-01-15',
            'equipment_id' => 2
        ]);
    }
}
