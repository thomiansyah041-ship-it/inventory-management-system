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
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('borrower_id')->constrained()->onDelete('cascade');
            $table->foreignId('location_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Staff yang input
            $table->enum('type', ['out', 'in']); // out = pinjam, in = kembali
            $table->integer('quantity');
            $table->enum('condition', ['baik', 'rusak', 'maintenance', 'hilang'])->default('baik');
            $table->text('notes')->nullable();
            $table->timestamp('loan_date'); // Tanggal pinjam
            $table->timestamp('return_date')->nullable(); // Tanggal kembali (null jika belum kembali)
            $table->enum('status', ['active', 'returned', 'overdue'])->default('active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
