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
        Schema::table('products', function (Blueprint $table) {
            $table->enum('condition', ['baik', 'rusak', 'maintenance', 'hilang'])
                  ->default('baik')
                  ->after('min_stock');
            $table->string('asset_id')->nullable()->unique()->after('sku'); // Format: 001, 002, etc
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['condition', 'asset_id']);
        });
    }
};
