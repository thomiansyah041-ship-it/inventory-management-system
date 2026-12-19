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
        // Update existing 'returned' and 'overdue' status to 'inactive'
        DB::table('loans')
            ->whereIn('status', ['returned', 'overdue'])
            ->update(['status' => 'inactive']);

        // Modify the enum to only have 'active' and 'inactive'
        DB::statement("ALTER TABLE loans MODIFY COLUMN status ENUM('active', 'inactive') NOT NULL DEFAULT 'active'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to original enum
        DB::statement("ALTER TABLE loans MODIFY COLUMN status ENUM('active', 'returned', 'overdue') NOT NULL DEFAULT 'active'");

        // Update 'inactive' back to 'returned' (assuming most inactive are returned)
        DB::table('loans')
            ->where('status', 'inactive')
            ->whereNotNull('return_date')
            ->update(['status' => 'returned']);
    }
};
