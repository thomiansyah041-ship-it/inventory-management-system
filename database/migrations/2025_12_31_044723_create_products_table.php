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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('sku')->unique()->index(); // Add Explicit Index
            $table->string('name');
            $table->string('unit')->default('Pcs'); // Add UoM
            $table->text('description')->nullable();
            $table->string('image_path')->nullable(); // Add Image
            $table->integer('min_stock')->default(0);
            $table->softDeletes(); // Add SoftDeletes
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
