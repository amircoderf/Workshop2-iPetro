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
        // Step 1: Convert any 'reviewed' status to 'pending' since we're removing 'reviewed'
        DB::table('inspections')
            ->where('status', 'reviewed')
            ->update(['status' => 'pending']);

        // Step 2: Change the column type to accept the new enum values
        // For SQLite, we need to recreate the table
        // For MySQL/PostgreSQL, we can use DB::statement
        
        $driver = DB::getDriverName();
        
        if ($driver === 'sqlite') {
            // SQLite doesn't support ALTER COLUMN, so we need a workaround
            // We'll use a temporary string column, then recreate
            Schema::table('inspections', function (Blueprint $table) {
                $table->string('status_temp')->nullable();
            });
            
            DB::table('inspections')->update([
                'status_temp' => DB::raw('status')
            ]);
            
            Schema::table('inspections', function (Blueprint $table) {
                $table->dropColumn('status');
            });
            
            Schema::table('inspections', function (Blueprint $table) {
                $table->enum('status', ['draft', 'pending', 'approved', 'rejected'])->default('draft');
            });
            
            DB::table('inspections')->update([
                'status' => DB::raw('status_temp')
            ]);
            
            Schema::table('inspections', function (Blueprint $table) {
                $table->dropColumn('status_temp');
            });
        } else {
            // For MySQL/PostgreSQL
            DB::statement("ALTER TABLE inspections MODIFY COLUMN status ENUM('draft', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'draft'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();
        
        if ($driver === 'sqlite') {
            Schema::table('inspections', function (Blueprint $table) {
                $table->string('status_temp')->nullable();
            });
            
            DB::table('inspections')->update([
                'status_temp' => DB::raw('status')
            ]);
            
            Schema::table('inspections', function (Blueprint $table) {
                $table->dropColumn('status');
            });
            
            Schema::table('inspections', function (Blueprint $table) {
                $table->enum('status', ['draft', 'pending', 'reviewed', 'approved'])->default('draft');
            });
            
            DB::table('inspections')->update([
                'status' => DB::raw('status_temp')
            ]);
            
            Schema::table('inspections', function (Blueprint $table) {
                $table->dropColumn('status_temp');
            });
        } else {
            // For MySQL/PostgreSQL
            DB::statement("ALTER TABLE inspections MODIFY COLUMN status ENUM('draft', 'pending', 'reviewed', 'approved') NOT NULL DEFAULT 'draft'");
        }
    }
};
