<?php

namespace App\Observers;

use App\Models\Product;

class ProductObserver
{
    public function creating(Product $product): void
    {
        if (empty($product->sku)) {
            $product->sku = $this->generateSku($product);
        }
    }

    private function generateSku(Product $product): string
    {
        // Load relationships if not loaded (Category & Brand)
        $category = \App\Models\Category::find($product->category_id);
        $brand = \App\Models\Brand::find($product->brand_id);

        if (!$category || !$brand) {
            // Fallback random jika data master korup/hilang
            return 'UNK-' . strtoupper(uniqid());
        }

        $prefix = $category->code . '-' . $brand->code;

        // Generate unique SKU with retry mechanism
        $maxAttempts = 100;
        $attempt = 0;

        do {
            $attempt++;

            // Find the next available number (including soft deleted ones)
            $lastProduct = Product::withTrashed()
                ->where('sku', 'like', "$prefix-%")
                ->orderByRaw('CAST(SUBSTRING_INDEX(sku, "-", -1) AS UNSIGNED) DESC')
                ->first();

            if ($lastProduct) {
                // Extract number from the last SKU
                $parts = explode('-', $lastProduct->sku);
                $lastNumber = intval(end($parts));
                $newNumber = $lastNumber + $attempt; // Add attempt to avoid duplicates
            } else {
                $newNumber = $attempt;
            }

            $sku = $prefix . '-' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);

            // Check if this SKU already exists (including soft deleted)
            $exists = Product::withTrashed()->where('sku', $sku)->exists();

            if (!$exists) {
                return $sku;
            }

        } while ($attempt < $maxAttempts);

        // If we couldn't generate a unique SKU after max attempts, use timestamp
        return $prefix . '-' . str_pad(time() % 999999, 6, '0', STR_PAD_LEFT);
    }
}
