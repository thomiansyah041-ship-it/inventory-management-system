<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Brand;
use App\Models\Category;
use App\Http\Requests\StoreProductRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    // Hapus __construct jika hanya berisi komentar mati.

    public function index()
    {
        // 1. Gunakan Spatie Query Builder untuk otomatisasi filter & search
        $products = QueryBuilder::for(Product::class)
            ->allowedFilters([
                'brand_id',
                'category_id',
                'condition', // Add condition filter
                // Custom filter untuk search global
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where(function ($q) use ($value) {
                        $q->where('name', 'like', "%{$value}%")
                          ->orWhere('sku', 'like', "%{$value}%")
                          ->orWhere('asset_id', 'like', "%{$value}%")
                          ->orWhere('description', 'like', "%{$value}%")
                          ->orWhereHas('brand', fn($q) => $q->where('name', 'like', "%{$value}%"))
                          ->orWhereHas('category', fn($q) => $q->where('name', 'like', "%{$value}%"));
                    });
                }),
                // Custom filter untuk stock status
                AllowedFilter::scope('stock_status', 'filterStockStatus'),
            ])
            // 2. Eager Load relasi yang dibutuhkan
            ->with([
                'brand',
                'category',
                'inventories.location',
                // Add last loan with borrower location
                'loans' => function($query) {
                    $query->with(['borrower', 'borrowerLocation', 'returnLocation'])
                          ->latest('loan_date')
                          ->limit(1);
                },
                // Add active loans for location distribution
                'activeLoans' => function($query) {
                    $query->with(['borrower', 'borrowerLocation'])
                          ->where('status', 'active');
                }
            ])
            // 3. BEST PRACTICE: Hitung total stock di database, bukan di PHP loop
            ->withSum('inventories as total_stock', 'quantity')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Add stock summary to each product
        $products->getCollection()->transform(function ($product) {
            // Calculate stock summary directly from inventories collection
            $stockSummary = [
                'baik' => (int) $product->inventories->where('condition', 'baik')->sum('quantity'),
                'rusak' => (int) $product->inventories->where('condition', 'rusak')->sum('quantity'),
                'maintenance' => (int) $product->inventories->where('condition', 'maintenance')->sum('quantity'),
                'hilang' => (int) $product->inventories->where('condition', 'hilang')->sum('quantity'),
            ];

            $product->stock_summary = $stockSummary;

            // Add last loan location info
            $lastLoan = $product->loans->first(); // Already ordered by latest loan_date
            if ($lastLoan && $lastLoan->borrowerLocation) {
                $product->last_loan_location = [
                    'name' => $lastLoan->borrowerLocation->name,
                    'borrower' => $lastLoan->borrower->name ?? 'N/A',
                    'loan_date' => $lastLoan->loan_date,
                    'status' => $lastLoan->status
                ];
            } else {
                $product->last_loan_location = null;
            }

            // Add current location info (where the item actually is now)
            if ($lastLoan && $lastLoan->status === 'active') {
                // Item is currently borrowed - show borrower location
                $product->current_location = [
                    'name' => $lastLoan->borrowerLocation->name ?? 'Unknown',
                    'type' => 'borrowed',
                    'details' => 'Sedang dipinjam oleh ' . ($lastLoan->borrower->name ?? 'N/A'),
                    'since' => $lastLoan->loan_date
                ];
            } else if ($lastLoan && $lastLoan->status === 'inactive' && $lastLoan->return_date) {
                // Item was returned - show return location
                $returnLocation = $lastLoan->returnLocation ?? $lastLoan->location;
                $product->current_location = [
                    'name' => $returnLocation->name ?? 'Unknown',
                    'type' => 'returned',
                    'details' => 'Dikembalikan pada ' . $lastLoan->return_date->format('d/m/Y'),
                    'since' => $lastLoan->return_date
                ];
            } else {
                // Item is in inventory - show primary inventory location
                $primaryInventory = $product->inventories
                    ->where('condition', 'baik')
                    ->where('quantity', '>', 0)
                    ->sortByDesc('quantity')
                    ->first();

                if ($primaryInventory) {
                    $product->current_location = [
                        'name' => $primaryInventory->location->name ?? 'Unknown',
                        'type' => 'inventory',
                        'details' => 'Tersedia di inventory',
                        'since' => null
                    ];
                } else {
                    $product->current_location = [
                        'name' => 'Unknown',
                        'type' => 'unknown',
                        'details' => 'Lokasi tidak diketahui',
                        'since' => null
                    ];
                }
            }

            // Add location distribution info
            $locationDistribution = [];

            // 1. Add inventory locations (available stock)
            foreach ($product->inventories as $inventory) {
                if ($inventory->quantity > 0 && $inventory->condition === 'baik') {
                    $locationDistribution[] = [
                        'location_name' => $inventory->location->name ?? 'Unknown',
                        'type' => 'inventory',
                        'quantity' => $inventory->quantity,
                        'details' => 'Tersedia di inventory',
                        'icon' => '📦'
                    ];
                }
            }

            // 2. Add borrowed locations (active loans)
            $borrowedByLocation = [];
            foreach ($product->activeLoans as $loan) {
                $locationName = $loan->borrowerLocation->name ?? 'Unknown';
                if (!isset($borrowedByLocation[$locationName])) {
                    $borrowedByLocation[$locationName] = [
                        'location_name' => $locationName,
                        'type' => 'borrowed',
                        'quantity' => 0,
                        'borrowers' => [],
                        'icon' => '🔄'
                    ];
                }
                $borrowedByLocation[$locationName]['quantity'] += $loan->quantity;
                $borrowedByLocation[$locationName]['borrowers'][] = $loan->borrower->name ?? 'N/A';
            }

            // Add borrowed locations to distribution
            foreach ($borrowedByLocation as $location) {
                $location['details'] = 'Dipinjam oleh ' . implode(', ', array_unique($location['borrowers']));
                unset($location['borrowers']); // Remove borrowers array from final output
                $locationDistribution[] = $location;
            }

            $product->location_distribution = $locationDistribution;

            // Debug: Log stock summary for debugging
            \Illuminate\Support\Facades\Log::info("Product {$product->id} ({$product->name}) stock summary:", $stockSummary);
            return $product;
        });

        return Inertia::render('Products/Index', [
            'products' => $products,
            // Load brands and categories directly instead of lazy loading
            'brands' => Brand::select('id', 'name', 'code')->get(),
            'categories' => Category::select('id', 'name', 'code', 'type')->get(),
            'locations' => \App\Models\Location::select('id', 'name', 'code')->get(),
            'filters' => [
                'search' => request()->get('filter.search'),
                'brand_id' => request()->get('filter.brand_id'),
                'category_id' => request()->get('filter.category_id'),
                'condition' => request()->get('filter.condition'),
                'stock_status' => request()->get('filter.stock_status'),
            ]
        ]);
    }

    public function create()
    {
        // Since you're using a modal/sheet in Index.vue, redirect to index
        return redirect()->route('products.index');
    }

    /**
     * Store a newly created product.
     */
    public function store(StoreProductRequest $request)
    {
        try {
            $validated = $request->validated();

            DB::transaction(function () use ($request, $validated) {
                // Auto-generate Asset ID if not provided
                if (empty($validated['asset_id'])) {
                    $validated['asset_id'] = $this->generateAssetId();
                }

                // Create product (exclude transaction fields)
                $productData = collect($validated)->except([
                    'transaction_type', 'location_id', 'quantity', 'borrower_id', 'notes'
                ])->toArray();

                $product = Product::create($productData);

                // Handle stock transaction if provided
                if ($request->filled(['transaction_type', 'location_id', 'quantity']) && $request->quantity > 0) {
                    if ($request->transaction_type === 'in') {
                        // Stock In - Add to inventory
                        $inventory = \App\Models\Inventory::firstOrCreate(
                            [
                                'product_id' => $product->id,
                                'location_id' => $request->location_id,
                                'condition' => 'baik', // Default condition for new stock
                            ],
                            ['quantity' => 0]
                        );
                        $inventory->increment('quantity', $request->quantity);

                        // Create stock mutation record
                        \App\Models\StockMutation::create([
                            'inventory_id' => $inventory->id,
                            'user_id' => Auth::id(),
                            'type' => 'in',
                            'quantity' => $request->quantity,
                            'notes' => $request->notes ?? 'Initial stock for new product',
                        ]);
                    }
                    // Remove the 'out' transaction handling - it should be done in Loans page
                }
            });

            return redirect()->back()->with('success', 'Produk berhasil dibuat dengan transaksi stok.');
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // Handle duplicate asset_id or sku error
            if (str_contains($e->getMessage(), 'products_asset_id_unique')) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['asset_id' => 'Asset ID sudah digunakan. Silakan coba lagi atau masukkan Asset ID yang berbeda.']);
            }
            if (str_contains($e->getMessage(), 'products_sku_unique')) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['sku' => 'SKU sudah digunakan. Silakan coba lagi atau masukkan SKU yang berbeda.']);
            }
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['general' => 'Terjadi kesalahan saat membuat produk: ' . $e->getMessage()]);
        }
    }

    public function edit(Product $product)
    {
        // Since you're using a modal/sheet in Index.vue, redirect to index
        return redirect()->route('products.index');
    }

    /**
     * Update the specified product.
     */
    public function update(StoreProductRequest $request, Product $product)
    {
        try {
            DB::transaction(function () use ($request, $product) {
                // Update product details
                $product->update($request->validated());

                // Handle stock correction if quantity is provided and transaction_type is not set (or is set to empty/correction mode)
                // We check if transaction_type is empty OR if it's explicitly NOT 'in'/'out' (though validation rules might restrict this,
                // but we modified frontend to set it to null)
                if ($request->has('quantity') && $request->filled('location_id')) {

                    $locationId = $request->location_id;
                    $newQuantity = (int) $request->quantity;
                    $condition = $product->condition ?? 'baik'; // Default to product condition or 'baik'

                    // Find or create inventory for this location
                    $inventory = \App\Models\Inventory::firstOrCreate(
                        [
                            'product_id' => $product->id,
                            'location_id' => $locationId,
                            'condition' => $condition,
                        ],
                        ['quantity' => 0]
                    );

                    $currentQuantity = $inventory->quantity;
                    $diff = $newQuantity - $currentQuantity;

                    if ($diff != 0) {
                        // Update inventory quantity
                        $inventory->quantity = $newQuantity;
                        $inventory->save();

                        // Create mutation record
                        // If diff > 0, it's like 'in'
                        // If diff < 0, it's like 'out'
                        $type = $diff > 0 ? 'in' : 'out';
                        $absDiff = abs($diff);

                        \App\Models\StockMutation::create([
                            'inventory_id' => $inventory->id,
                            'user_id' => Auth::id(),
                            'type' => $type,
                            'quantity' => $absDiff,
                            'notes' => 'Stock correction via Product Edit' . ($request->notes ? ': ' . $request->notes : ''),
                        ]);
                    }
                }
            });

            return redirect()->back()->with('success', 'Produk berhasil diperbarui.');

        } catch (\Exception $e) {
             return redirect()->back()
                ->withInput()
                ->withErrors(['general' => 'Terjadi kesalahan saat memperbarui produk: ' . $e->getMessage()]);
        }
    }

    /**
     * Get product by SKU or Asset ID for QR scanning
     */
    public function getProductByCode($code)
    {
        $product = Product::where('sku', $code)
            ->orWhere('asset_id', $code)
            ->with(['brand', 'category', 'inventories.location'])
            ->withSum('inventories as total_stock', 'quantity')
            ->firstOrFail();

        return response()->json($product);
    }

    /**
     * Adjust quantity of specific condition
     */
    public function adjustConditionQuantity(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'location_id' => 'required|exists:locations,id',
            'condition' => 'required|in:baik,rusak,maintenance,hilang',
            'quantity' => 'required|integer|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $productId = (int) $request->product_id;
        $locationId = (int) $request->location_id;
        $condition = $request->condition;
        $newQuantity = (int) $request->quantity;

        DB::transaction(function () use ($productId, $locationId, $condition, $newQuantity, $request) {
            // Find or create the inventory record
            $inventory = \App\Models\Inventory::firstOrCreate(
                [
                    'product_id' => $productId,
                    'location_id' => $locationId,
                    'condition' => $condition,
                ],
                ['quantity' => 0]
            );

            $oldQuantity = $inventory->quantity;
            $difference = $newQuantity - $oldQuantity;

            // Update the quantity
            $inventory->quantity = $newQuantity;
            $inventory->save();

            // Create stock mutation record for tracking
            if ($difference != 0) {
                $type = $difference > 0 ? 'in' : 'out';
                $mutationQuantity = abs($difference);

                \App\Models\StockMutation::create([
                    'inventory_id' => $inventory->id,
                    'user_id' => Auth::id(),
                    'type' => $type,
                    'quantity' => $mutationQuantity,
                    'note' => "Quantity adjustment: {$oldQuantity} → {$newQuantity}" . ($request->notes ? ': ' . $request->notes : ''),
                ]);
            }
        });

        return redirect()->back()->with('success', "Jumlah {$condition} berhasil diubah menjadi {$newQuantity} unit.");
    }

    /**
     * Change condition of inventory items
     */
    public function changeCondition(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'location_id' => 'required|exists:locations,id',
            'from_condition' => 'required|in:baik,rusak,maintenance,hilang',
            'to_condition' => 'required|in:baik,rusak,maintenance,hilang|different:from_condition',
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        $productId = (int) $request->product_id;
        $locationId = (int) $request->location_id;
        $fromCondition = $request->from_condition;
        $toCondition = $request->to_condition;
        $quantity = (int) $request->quantity;

        // Debug logging
        Log::info('Condition change request:', [
            'product_id' => $productId,
            'location_id' => $locationId,
            'from_condition' => $fromCondition,
            'to_condition' => $toCondition,
            'quantity' => $quantity,
        ]);

        // Check if enough stock available in the source condition
        $sourceInventory = \App\Models\Inventory::where('product_id', $productId)
            ->where('location_id', $locationId)
            ->where('condition', $fromCondition)
            ->first();

        Log::info('Source inventory found:', [
            'inventory' => $sourceInventory ? $sourceInventory->toArray() : null,
        ]);

        if (!$sourceInventory || $sourceInventory->quantity < $quantity) {
            return redirect()->back()->withErrors([
                'quantity' => "Stok tidak mencukupi. Tersedia: " . ($sourceInventory->quantity ?? 0) . ", diminta: {$quantity}"
            ]);
        }

        DB::transaction(function () use ($productId, $locationId, $fromCondition, $toCondition, $quantity, $request) {
            // Reduce from source condition
            $sourceInventory = \App\Models\Inventory::where('product_id', $productId)
                ->where('location_id', $locationId)
                ->where('condition', $fromCondition)
                ->lockForUpdate() // Add row locking to prevent race conditions
                ->first();

            if (!$sourceInventory) {
                throw new \Exception("Source inventory not found in transaction");
            }

            Log::info('Before decrement - Source inventory:', [
                'id' => $sourceInventory->id,
                'quantity_before' => $sourceInventory->quantity,
                'decrement_amount' => $quantity,
            ]);

            // Use direct SQL update to ensure the operation happens
            $affectedRows = DB::table('inventories')
                ->where('id', $sourceInventory->id)
                ->where('quantity', '>=', $quantity) // Additional safety check
                ->decrement('quantity', $quantity);

            if ($affectedRows === 0) {
                throw new \Exception("Failed to decrement source inventory - insufficient stock or concurrent modification");
            }

            // Refresh to get updated quantity
            $sourceInventory->refresh();
            Log::info('After decrement - Source inventory:', [
                'id' => $sourceInventory->id,
                'quantity_after' => $sourceInventory->quantity,
            ]);

            // Add to target condition
            $targetInventory = \App\Models\Inventory::firstOrCreate(
                [
                    'product_id' => $productId,
                    'location_id' => $locationId,
                    'condition' => $toCondition,
                ],
                ['quantity' => 0]
            );

            Log::info('Before increment - Target inventory:', [
                'id' => $targetInventory->id,
                'quantity_before' => $targetInventory->quantity,
                'increment_amount' => $quantity,
            ]);

            // Use direct SQL update for target as well
            DB::table('inventories')
                ->where('id', $targetInventory->id)
                ->increment('quantity', $quantity);

            // Refresh to get updated quantity
            $targetInventory->refresh();
            Log::info('After increment - Target inventory:', [
                'id' => $targetInventory->id,
                'quantity_after' => $targetInventory->quantity,
            ]);

            // Create stock mutation records for tracking
            \App\Models\StockMutation::create([
                'inventory_id' => $sourceInventory->id,
                'user_id' => Auth::id(),
                'type' => 'out',
                'quantity' => $quantity,
                'note' => "Condition change: {$fromCondition} → {$toCondition}" . ($request->notes ? ': ' . $request->notes : ''),
            ]);

            \App\Models\StockMutation::create([
                'inventory_id' => $targetInventory->id,
                'user_id' => Auth::id(),
                'type' => 'in',
                'quantity' => $quantity,
                'note' => "Condition change: {$fromCondition} → {$toCondition}" . ($request->notes ? ': ' . $request->notes : ''),
            ]);
        });

        return redirect()->back()->with('success', "Kondisi barang berhasil diubah dari {$fromCondition} ke {$toCondition} sebanyak {$quantity} unit.");
    }

    /**
     * Remove the specified product.
     */
    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->back()->with('success', 'Produk berhasil dihapus.');
    }

    /**
     * Generate unique Asset ID
     */
    private function generateAssetId(): string
    {
        $prefix = 'AST';
        $maxAttempts = 100;

        for ($i = 0; $i < $maxAttempts; $i++) {
            // Generate random 6-digit number
            $number = str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
            $assetId = $prefix . '-' . $number;

            // Check if this asset_id already exists
            if (!Product::where('asset_id', $assetId)->exists()) {
                return $assetId;
            }
        }

        // Fallback: use timestamp if all random attempts fail
        return $prefix . '-' . time();
    }
}
