<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\House;

class HouseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $houses = ['MAKKA', 'MADINA', 'QUDS', 'KARBALA'];

        foreach ($houses as $house) {
            House::create(['name' => $house]);
        }
    }
}
