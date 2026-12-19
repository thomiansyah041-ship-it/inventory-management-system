<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Location;
use App\Models\Product;
use App\Models\StockMutation;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Low Stock Alerts (Products where sum of inventory < min_stock)
        $lowStockProducts = Product::withSum('inventories', 'quantity')
    ->whereRaw('(SELECT COALESCE(SUM(quantity), 0) FROM inventories WHERE inventories.product_id = products.id) <= products.min_stock') // Termasuk yang belum ada stok sama sekali
            ->take(5)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'current_stock' => $product->inventories_sum_quantity ?? 0,
                    'min_stock' => $product->min_stock,
                ];
            });

        // 2. Recent Activity - Optimized with joins to avoid N+1 and null issues
        $recentMutations = StockMutation::join('inventories', 'stock_mutations.inventory_id', '=', 'inventories.id')
            ->join('products', 'inventories.product_id', '=', 'products.id')
            ->join('users', 'stock_mutations.user_id', '=', 'users.id')
            ->select([
                'stock_mutations.id',
                'products.name as product_name',
                'products.sku',
                'stock_mutations.type',
                'stock_mutations.quantity',
                'users.name as user_name',
                'stock_mutations.created_at'
            ])
            ->whereNull('products.deleted_at') // Only non-deleted products
            ->latest('stock_mutations.created_at')
            ->take(5)
            ->get()
            ->map(function ($mutation) {
                return [
                    'id' => $mutation->id,
                    'product_name' => $mutation->product_name,
                    'sku' => $mutation->sku,
                    'type' => $mutation->type,
                    'quantity' => $mutation->quantity,
                    'user' => $mutation->user_name,
                    'time' => $mutation->created_at->diffForHumans(),
                ];
            });

        // 3. Summary Stats
        $stats = [
            'total_products' => Product::count(),
            'total_stock_value' => Inventory::sum('quantity'), // Total items count
            'locations_count' => Location::count(),
        ];

        return Inertia::render('Dashboard', [
            'lowStockProducts' => $lowStockProducts,
            'recentMutations' => $recentMutations,
            'stats' => $stats
        ]);
    }
}
