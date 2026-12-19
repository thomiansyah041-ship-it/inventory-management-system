<?php

namespace App\Services;

use App\Models\Product;

class ProductService
{
    public function getAllProducts()
    {
        // Gunakan eager loading 'with' agar tidak terjadi N+1 Query (Masalah performa)
        return Product::with(['category', 'brand'])
            ->latest()
            ->paginate(10);
    }

    public function createProduct(array $data)
    {
        return Product::create($data);
    }
}
