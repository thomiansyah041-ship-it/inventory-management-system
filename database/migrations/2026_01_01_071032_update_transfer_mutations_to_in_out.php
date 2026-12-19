<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update existing transfer mutations to be either 'in' or 'out'
        // For transfers, we need to determine which is 'out' (from source) and which is 'in' (to destination)

        $transferMutations = DB::table('stock_mutations')
            ->where('type', 'transfer')
            ->whereNotNull('transfer_reference')
            ->get()
            ->groupBy('transfer_reference');

        foreach ($transferMutations as $reference => $mutations) {
            foreach ($mutations as $mutation) {
                // Get inventory to determine location
                $inventory = DB::table('inventories')
                    ->where('id', $mutation->inventory_id)
                    ->first();

                if ($inventory) {
                    // If inventory location matches from_location_id, it's an 'out'
                    // If inventory location matches to_location_id, it's an 'in'
                    if ($inventory->location_id == $mutation->from_location_id) {
                        DB::table('stock_mutations')
                            ->where('id', $mutation->id)
                            ->update([
                                'type' => 'out',
                                'receiver' => 'Transfer to Location'
                            ]);
                    } elseif ($inventory->location_id == $mutation->to_location_id) {
                        DB::table('stock_mutations')
                            ->where('id', $mutation->id)
                            ->update(['type' => 'in']);
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to transfer type
        DB::table('stock_mutations')
            ->whereNotNull('transfer_reference')
            ->update(['type' => 'transfer']);
    }
};
