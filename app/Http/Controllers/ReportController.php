<?php

namespace App\Http\Controllers;

use App\Models\StockMutation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

class ReportController extends Controller
{
    public function mutations(Request $request)
    {
        $query = QueryBuilder::for(StockMutation::class)
            ->allowedFilters([
                'type',
                AllowedFilter::partial('products.name'),
                AllowedFilter::partial('products.sku'),
                AllowedFilter::partial('users.name'),
                AllowedFilter::partial('receiver'),
                AllowedFilter::callback('date_from', function ($query, $value) {
                    $query->whereDate('stock_mutations.created_at', '>=', $value);
                }),
                AllowedFilter::callback('date_to', function ($query, $value) {
                    $query->whereDate('stock_mutations.created_at', '<=', $value);
                }),
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where(function($q) use ($value) {
                        $q->where('products.name', 'like', "%{$value}%")
                          ->orWhere('products.sku', 'like', "%{$value}%")
                          ->orWhere('users.name', 'like', "%{$value}%")
                          ->orWhere('stock_mutations.receiver', 'like', "%{$value}%");
                    });
                }),
            ])
            ->join('inventories', 'stock_mutations.inventory_id', '=', 'inventories.id')
            ->join('products', 'inventories.product_id', '=', 'products.id')
            ->join('locations', 'inventories.location_id', '=', 'locations.id')
            ->join('users', 'stock_mutations.user_id', '=', 'users.id')
            ->select([
                'stock_mutations.*',
                'products.name as product_name',
                'products.sku as product_sku',
                'inventories.condition as product_condition',
                'locations.name as location_name',
                'users.name as user_name'
            ])
            ->latest('stock_mutations.created_at');

        $mutations = $query->paginate(10)->withQueryString();

        return Inertia::render('Reports/Mutations', [
            'mutations' => $mutations,
            'filters' => [
                'search' => $request->get('filter.search'),
                'type' => $request->get('filter.type'),
                'date_from' => $request->get('filter.date_from'),
                'date_to' => $request->get('filter.date_to'),
            ]
        ]);
    }

    public function exportMutations(Request $request)
    {
        $filename = 'mutations-' . date('Y-m-d-His') . '.csv';

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = [
            'Date',
            'Time',
            'Product Name',
            'SKU',
            'Type',
            'Quantity',
            'Location',
            'Condition',
            'Admin/User',
            'Receiver/Borrower',
            'Notes'
        ];

        $callback = function() use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            $query = QueryBuilder::for(StockMutation::class)
                ->allowedFilters([
                    'type',
                    AllowedFilter::callback('date_from', function ($query, $value) {
                        $query->whereDate('stock_mutations.created_at', '>=', $value);
                    }),
                    AllowedFilter::callback('date_to', function ($query, $value) {
                        $query->whereDate('stock_mutations.created_at', '<=', $value);
                    }),
                    AllowedFilter::callback('search', function ($query, $value) {
                        $query->where(function($q) use ($value) {
                            $q->where('products.name', 'like', "%{$value}%")
                                ->orWhere('products.sku', 'like', "%{$value}%")
                                ->orWhere('users.name', 'like', "%{$value}%")
                                ->orWhere('stock_mutations.receiver', 'like', "%{$value}%");
                        });
                    }),
                ])
                ->join('inventories', 'stock_mutations.inventory_id', '=', 'inventories.id')
                ->join('products', 'inventories.product_id', '=', 'products.id')
                ->join('locations', 'inventories.location_id', '=', 'locations.id')
                ->join('users', 'stock_mutations.user_id', '=', 'users.id')
                ->select([
                    'stock_mutations.*',
                    'products.name as product_name',
                    'products.sku as product_sku',
                    'inventories.condition as product_condition',
                    'locations.name as location_name',
                    'users.name as user_name'
                ])
                ->latest('stock_mutations.created_at');

            $query->chunk(100, function($mutations) use ($file) {
                foreach ($mutations as $row) {
                    fputcsv($file, [
                        $row->created_at->format('Y-m-d'),
                        $row->created_at->format('H:i:s'),
                        $row->product_name,
                        $row->product_sku,
                        strtoupper($row->type),
                        $row->quantity,
                        $row->location_name,
                        ucfirst($row->product_condition),
                        $row->user_name,
                        $row->receiver ?? '-',
                        $row->notes
                    ]);
                }
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
