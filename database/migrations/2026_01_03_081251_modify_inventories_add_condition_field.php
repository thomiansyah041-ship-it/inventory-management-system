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
        // First, add the condition column
        Schema::table('inventories', function (Blueprint $table) {
            $table->enum('condition', ['baik', 'rusak', 'maintenance', 'hilang'])->default('baik')->after('location_id');
        });

        // Add the new unique constraint with condition (without dropping the old one first)
        Schema::table('inventories', function (Blueprint $table) {
            $table->unique(['product_id', 'location_id', 'condition'], 'inventories_product_location_condition_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the new unique constraint
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropUnique('inventories_product_location_condition_unique');
        });

        // Drop the condition column
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropColumn('condition');
        });
    }
};
