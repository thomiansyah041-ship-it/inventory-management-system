<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\StockMutation;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Exception;

class InventoryService
{
    /**
     * Handle Stock In (Masuk Barang)
     */
    public function stockIn(int $productId, int $locationId, int $quantity, int $userId, ?string $note = null)
    {
        return DB::transaction(function () use ($productId, $locationId, $quantity, $userId, $note) {
            // 1. Update or Create Inventory Record
            $inventory = Inventory::firstOrCreate(
                ['product_id' => $productId, 'location_id' => $locationId],
                ['quantity' => 0]
            );

            $inventory->increment('quantity', $quantity);

            // 2. Log Mutation
            StockMutation::create([
                'inventory_id' => $inventory->id,
                'user_id' => $userId,
                'type' => 'in',
                'quantity' => $quantity,
                'note' => $note,
                'created_at' => now(),
            ]);

            return $inventory;
        });
    }

    /**
     * Handle Stock Out (Keluar Barang)
     */
    public function stockOut(int $productId, int $locationId, int $quantity, int $userId, string $receiver, ?string $note = null, ?int $toLocationId = null)
    {
        return DB::transaction(function () use ($productId, $locationId, $quantity, $userId, $receiver, $note, $toLocationId) {
            // 1. Check Inventory
            $inventory = Inventory::where('product_id', $productId)
                ->where('location_id', $locationId)
                ->first();

            if (!$inventory || $inventory->quantity < $quantity) {
                throw new Exception("Stock insufficient in this location.");
            }

            // 2. Decrement Stock
            $inventory->decrement('quantity', $quantity);

            // 3. Log Mutation
            StockMutation::create([
                'inventory_id' => $inventory->id,
                'user_id' => $userId,
                'type' => 'out',
                'quantity' => $quantity,
                'receiver' => $receiver,
                'note' => $note,
                'from_location_id' => $locationId,
                'to_location_id' => $toLocationId, // Where it's going (if specified)
                'created_at' => now(),
            ]);

            return $inventory;
        });
    }

    /**
     * Handle Stock Transfer (Pindah Barang antar Lokasi)
     */
    public function stockTransfer(int $productId, int $fromLocationId, int $toLocationId, int $quantity, int $userId, ?string $note = null)
    {
        return DB::transaction(function () use ($productId, $fromLocationId, $toLocationId, $quantity, $userId, $note) {
            // Generate unique reference for this transfer
            $transferRef = 'TRF-' . now()->format('YmdHis') . '-' . $productId;

            // 1. Stock OUT from source location
            $fromInventory = Inventory::where('product_id', $productId)
                ->where('location_id', $fromLocationId)
                ->first();

            if (!$fromInventory || $fromInventory->quantity < $quantity) {
                throw new Exception("Insufficient stock in source location.");
            }

            $fromInventory->decrement('quantity', $quantity);

            // 2. Stock IN to destination location
            $toInventory = Inventory::firstOrCreate(
                ['product_id' => $productId, 'location_id' => $toLocationId],
                ['quantity' => 0]
            );

            $toInventory->increment('quantity', $quantity);

            // 3. Log mutations as OUT and IN (not transfer)
            StockMutation::create([
                'inventory_id' => $fromInventory->id,
                'user_id' => $userId,
                'type' => 'out',
                'quantity' => $quantity,
                'receiver' => 'Transfer to Location',
                'note' => $note,
                'from_location_id' => $fromLocationId,
                'to_location_id' => $toLocationId,
                'transfer_reference' => $transferRef,
                'created_at' => now(),
            ]);

            StockMutation::create([
                'inventory_id' => $toInventory->id,
                'user_id' => $userId,
                'type' => 'in',
                'quantity' => $quantity,
                'note' => $note,
                'from_location_id' => $fromLocationId,
                'to_location_id' => $toLocationId,
                'transfer_reference' => $transferRef,
                'created_at' => now(),
            ]);

            return ['from' => $fromInventory, 'to' => $toInventory, 'reference' => $transferRef];
        });
    }
}
