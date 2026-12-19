<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $brands = [
            ['code' => 'SNY', 'name' => 'Sony Electronics'],
            ['code' => 'SAM', 'name' => 'Samsung'],
            ['code' => 'LG', 'name' => 'LG Electronics'],
            ['code' => 'HP', 'name' => 'HP Inc.'],
            ['code' => 'DELL', 'name' => 'Dell Technologies'],
            ['code' => 'ASUS', 'name' => 'ASUS'],
            ['code' => 'MSI', 'name' => 'MSI'],
            ['code' => 'LOGI', 'name' => 'Logitech'],
            ['code' => 'CANON', 'name' => 'Canon'],
            ['code' => 'EPSON', 'name' => 'Epson'],
        ];

        foreach ($brands as $brand) {
            Brand::create($brand);
        }
    }
}
