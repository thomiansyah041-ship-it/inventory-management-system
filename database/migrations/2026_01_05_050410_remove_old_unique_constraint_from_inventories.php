<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            // Drop the old unique constraint that conflicts with the new one
            $table->dropUnique('inventories_product_id_location_id_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            // Add back the old unique constraint
            $table->unique(['product_id', 'location_id'], 'inventories_product_id_location_id_unique');
        });
    }
};
