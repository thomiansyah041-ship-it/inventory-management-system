<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Product;
use App\Models\Borrower;
use App\Models\Location;
use App\Models\Inventory;
use App\Models\StockMutation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class LoanController extends Controller
{
    /**
     * Display a listing of loans
     */
    public function index()
    {
        $loans = Loan::with(['product.brand', 'product.category', 'borrower', 'location', 'borrowerLocation', 'user'])
            ->when(request('status'), function ($query, $status) {
                if ($status === 'active') {
                    $query->active();
                } elseif ($status === 'inactive') {
                    $query->inactive();
                }
            })
            ->when(request('search'), function ($query, $search) {
                $query->whereHas('product', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('sku', 'like', "%{$search}%");
                })->orWhereHas('borrower', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('npp', 'like', "%{$search}%");
                });
            })
            ->latest('loan_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Loans/Index', [
            'loans' => $loans,
            'products' => Product::with(['brand', 'inventories' => function ($query) {
                $query->where('condition', 'baik')->where('quantity', '>', 0);
            }])->get()->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'brand' => $product->brand,
                    'inventories' => $product->inventories->map(function ($inventory) {
                        return [
                            'location_id' => $inventory->location_id,
                            'quantity' => $inventory->quantity,
                        ];
                    }),
                ];
            }),
            'borrowers' => Borrower::select('id', 'npp', 'name', 'division')->get(),
            'locations' => Location::select('id', 'name', 'code')->get(),
            'filters' => [
                'status' => request('status'),
                'search' => request('search'),
            ],
            'stats' => [
                'active_loans' => Loan::active()->count(),
                'total_loans_today' => Loan::whereDate('loan_date', today())->count(),
                'total_returns_today' => Loan::whereDate('return_date', today())->count(),
            ]
        ]);
    }
    /**
     * Store a new loan (borrow item)
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'borrower_id' => 'required|exists:borrowers,id',
            'location_id' => 'required|exists:locations,id',
            'borrower_location_id' => 'required|exists:locations,id',
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        // Debug: Log received data
        \Illuminate\Support\Facades\Log::info('Loan request data:', [
            'product_id' => $request->product_id,
            'location_id' => $request->location_id,
            'quantity' => $request->quantity,
            'types' => [
                'product_id' => gettype($request->product_id),
                'location_id' => gettype($request->location_id),
                'quantity' => gettype($request->quantity),
            ]
        ]);

        // Convert string IDs to integers
        $productId = (int) $request->product_id;
        $borrowerId = (int) $request->borrower_id;
        $locationId = (int) $request->location_id;
        $borrowerLocationId = (int) $request->borrower_location_id;
        $quantity = (int) $request->quantity;

        // Check if enough stock available (only good condition can be borrowed)
        $inventory = Inventory::where('product_id', $productId)
            ->where('location_id', $locationId)
            ->where('condition', 'baik') // Only good condition items can be borrowed
            ->first();

        if (!$inventory) {
            return redirect()->back()->withErrors([
                'product_id' => 'Barang tidak tersedia dalam kondisi baik di lokasi yang dipilih. Silakan pilih lokasi lain atau barang lain.'
            ]);
        }

        if ($inventory->quantity < $quantity) {
            return redirect()->back()->withErrors([
                'quantity' => "Stok tidak mencukupi. Tersedia: {$inventory->quantity}, diminta: {$quantity}"
            ]);
        }

        DB::transaction(function () use ($request, $productId, $borrowerId, $locationId, $borrowerLocationId, $quantity, $inventory) {
            // Create loan record
            $loan = Loan::create([
                'product_id' => $productId,
                'borrower_id' => $borrowerId,
                'location_id' => $locationId,
                'borrower_location_id' => $borrowerLocationId,
                'user_id' => Auth::id(),
                'type' => 'out',
                'quantity' => $quantity,
                'condition' => 'baik', // Items are borrowed in good condition
                'notes' => $request->notes,
                'loan_date' => now(),
                'status' => 'active',
            ]);

            // Reduce inventory (only from good condition stock)
            $inventory->decrement('quantity', $quantity);

            // Create stock mutation record for loan
            $borrower = Borrower::find($borrowerId);
            StockMutation::create([
                'inventory_id' => $inventory->id,
                'user_id' => Auth::id(),
                'type' => 'out',
                'quantity' => $quantity,
                'receiver' => $borrower->name . ' (' . $borrower->npp . ')',
                'note' => 'Loan: ' . $quantity . ' unit(s) borrowed by ' . $borrower->name .
                         ($request->notes ? ' - ' . $request->notes : ''),
            ]);
        });

        return redirect()->back()->with('success', 'Barang berhasil dipinjam');
    }

    /**
     * Return a loaned item
     */
    public function return(Request $request, Loan $loan)
    {
        $request->validate([
            'condition' => 'required|in:baik,rusak,maintenance,hilang',
            'location_id' => 'required|exists:locations,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $returnLocationId = (int) $request->location_id;

        DB::transaction(function () use ($request, $loan, $returnLocationId) {
            // Update loan record
            $loan->update([
                'return_date' => now(),
                'return_location_id' => $returnLocationId, // Save return location
                'status' => 'inactive', // Change from 'returned' to 'inactive'
                'condition' => $request->condition, // Condition when returned
                'notes' => $request->notes,
            ]);

            // Add back to inventory based on returned condition and selected location
            $inventory = Inventory::firstOrCreate(
                [
                    'product_id' => $loan->product_id,
                    'location_id' => $returnLocationId, // Use selected return location
                    'condition' => $request->condition, // Create/find inventory with returned condition
                ],
                ['quantity' => 0]
            );

            $inventory->increment('quantity', $loan->quantity);

            // Create stock mutation record for return
            $borrower = $loan->borrower;
            $location = Location::find($returnLocationId);
            StockMutation::create([
                'inventory_id' => $inventory->id,
                'user_id' => Auth::id(),
                'type' => 'in',
                'quantity' => $loan->quantity,
                'receiver' => $borrower->name . ' (' . $borrower->npp . ')',
                'note' => 'Return: ' . $loan->quantity . ' unit(s) returned by ' . $borrower->name .
                         ' to ' . $location->name . ' in ' . $request->condition . ' condition' .
                         ($request->notes ? ' - ' . $request->notes : ''),
            ]);
        });

        return redirect()->back()->with('success', 'Barang berhasil dikembalikan');
    }

    /**
     * Delete a loan record
     */
    public function destroy(Loan $loan)
    {
        // Check if loan is active - if so, we need to restore inventory
        if ($loan->status === 'active') {
            DB::transaction(function () use ($loan) {
                // Restore inventory when deleting active loan
                $inventory = Inventory::where('product_id', $loan->product_id)
                    ->where('location_id', $loan->location_id)
                    ->where('condition', 'baik') // Active loans are always in good condition
                    ->first();

                if ($inventory) {
                    $inventory->increment('quantity', $loan->quantity);

                    // Create stock mutation record for loan deletion
                    $borrower = $loan->borrower;
                    StockMutation::create([
                        'inventory_id' => $inventory->id,
                        'user_id' => Auth::id(),
                        'type' => 'in',
                        'quantity' => $loan->quantity,
                        'receiver' => $borrower->name . ' (' . $borrower->npp . ')',
                        'note' => 'Loan Deleted: ' . $loan->quantity . ' unit(s) restored from cancelled loan by ' . $borrower->name,
                    ]);
                }

                // Delete the loan record
                $loan->delete();
            });

            return redirect()->back()->with('success', 'Loan record deleted and inventory restored');
        } else {
            // For inactive loans, just delete the record (no stock mutation needed)
            $loan->delete();
            return redirect()->back()->with('success', 'Loan record deleted');
        }
    }
}
