<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Location;
use App\Models\Inventory;

class InventoryConditionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get some products and locations
        $products = Product::take(5)->get();
        $locations = Location::take(3)->get();

        if ($products->isEmpty() || $locations->isEmpty()) {
            $this->command->info('No products or locations found. Please seed them first.');
            return;
        }

        foreach ($products as $product) {
            foreach ($locations as $location) {
                // Create inventory records with different conditions
                $conditions = [
                    'baik' => rand(5, 20),
                    'rusak' => rand(0, 3),
                    'maintenance' => rand(0, 2),
                    'hilang' => rand(0, 1),
                ];

                foreach ($conditions as $condition => $quantity) {
                    if ($quantity > 0) {
                        Inventory::updateOrCreate(
                            [
                                'product_id' => $product->id,
                                'location_id' => $location->id,
                                'condition' => $condition,
                            ],
                            [
                                'quantity' => $quantity,
                            ]
                        );
                    }
                }
            }
        }

        $this->command->info('Inventory with different conditions seeded successfully!');
    }
}
