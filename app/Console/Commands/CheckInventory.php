<?php

namespace App\Console\Commands;

use App\Models\Inventory;
use App\Models\StockMutation;
use Illuminate\Console\Command;

class CheckInventory extends Command
{
    protected $signature = 'inventory:check';
    protected $description = 'Check current inventory status';

    public function handle()
    {
        $this->info('=== CURRENT INVENTORY ===');

        $inventories = Inventory::with(['product', 'location'])->get();

        if ($inventories->isEmpty()) {
            $this->warn('No inventory data found.');
            return;
        }

        foreach ($inventories as $inventory) {
            $this->line(sprintf(
                '%s at %s: %d %s',
                $inventory->product->sku,
                $inventory->location->name,
                $inventory->quantity,
                $inventory->product->unit ?? 'units'
            ));
        }

        $this->info('=== RECENT STOCK MUTATIONS ===');

        $mutations = StockMutation::with(['inventory.product', 'inventory.location', 'user', 'fromLocation', 'toLocation'])
            ->latest()
            ->take(5)
            ->get();

        if ($mutations->isEmpty()) {
            $this->warn('No stock mutations found.');
            return;
        }

        foreach ($mutations as $mutation) {
            $type = strtoupper($mutation->type);
            $locationInfo = '';

            if ($mutation->type === 'transfer') {
                $fromLoc = $mutation->fromLocation->name ?? 'Unknown';
                $toLoc = $mutation->toLocation->name ?? 'Unknown';
                $locationInfo = "from {$fromLoc} to {$toLoc}";
            } else {
                $locationInfo = "at {$mutation->inventory->location->name}";
            }

            $this->line(sprintf(
                '%s %s %d %s %s by %s (%s)',
                $mutation->created_at->format('Y-m-d H:i'),
                $type,
                $mutation->quantity,
                $mutation->inventory->product->unit ?? 'units',
                $locationInfo,
                $mutation->user->name,
                $mutation->receiver ?? $mutation->transfer_reference ?? 'N/A'
            ));
        }

        return 0;
    }
}
