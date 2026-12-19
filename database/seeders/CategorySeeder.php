<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['code' => 'COMP', 'name' => 'Computer & Laptop'],
            ['code' => 'MOB', 'name' => 'Mobile & Tablet'],
            ['code' => 'TV', 'name' => 'Television & Audio'],
            ['code' => 'CAM', 'name' => 'Camera & Photography'],
            ['code' => 'PRINT', 'name' => 'Printer & Scanner'],
            ['code' => 'NET', 'name' => 'Network & Router'],
            ['code' => 'ACC', 'name' => 'Accessories'],
            ['code' => 'GAME', 'name' => 'Gaming'],
            ['code' => 'STOR', 'name' => 'Storage & Memory'],
            ['code' => 'SOFT', 'name' => 'Software & License'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
