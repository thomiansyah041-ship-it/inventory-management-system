<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TransactionController extends Controller
{
    protected $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    public function getProductBySku($sku)
    {
        $product = Product::where('sku', $sku)
            ->with(['brand', 'category', 'inventories.location']) // Load current stock info
            ->firstOrFail();

        return response()->json($product);
    }

    public function store(Request $request)
    {
        $request->validate([
            'type' => 'required|in:in,out',
            'product_id' => 'required|exists:products,id',
            'location_id' => 'required|exists:locations,id',
            'to_location_id' => 'nullable|exists:locations,id', // Optional destination
            'quantity' => 'required|integer|min:1',
            'receiver' => 'required_if:type,out|nullable|string',
            'note' => 'nullable|string'
        ]);

        try {
            if ($request->type === 'in') {
                $this->inventoryService->stockIn(
                    $request->product_id,
                    $request->location_id,
                    $request->quantity,
                    Auth::id(),
                    $request->note
                );
            } else { // out
                // If to_location_id is provided and different from location_id, it's a transfer
                if ($request->to_location_id && $request->to_location_id != $request->location_id) {
                    $this->inventoryService->stockTransfer(
                        $request->product_id,
                        $request->location_id, // From
                        $request->to_location_id, // To
                        $request->quantity,
                        Auth::id(),
                        $request->note
                    );
                } else {
                    // Regular stock out (external)
                    $this->inventoryService->stockOut(
                        $request->product_id,
                        $request->location_id,
                        $request->quantity,
                        Auth::id(),
                        $request->receiver,
                        $request->note,
                        $request->to_location_id // Track destination even if external
                    );
                }
            }

            return redirect()->back()->with('success', 'Transaction successful.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
