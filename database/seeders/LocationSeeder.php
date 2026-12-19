<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = [
            ['code' => 'WH01', 'name' => 'Main Warehouse'],
            ['code' => 'WH02', 'name' => 'Secondary Warehouse'],
            ['code' => 'SHOP', 'name' => 'Shop Floor'],
            ['code' => 'OFF', 'name' => 'Office Storage'],
            ['code' => 'RET', 'name' => 'Return Area'],
        ];

        foreach ($locations as $location) {
            Location::create($location);
        }
    }
}
