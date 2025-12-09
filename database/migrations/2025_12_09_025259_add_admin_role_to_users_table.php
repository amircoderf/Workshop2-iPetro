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
        // SQLite doesn't support modifying enums, so we need to check the database type
        $driver = Schema::connection(null)->getConnection()->getDriverName();
        
        if ($driver === 'sqlite') {
            // For SQLite, we need to recreate the table
            Schema::table('users', function (Blueprint $table) {
                $table->string('role_temp')->nullable()->after('role');
            });
            
            DB::statement("UPDATE users SET role_temp = role");
            
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role');
            });
            
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['admin', 'manager', 'inspector'])->default('inspector')->after('email');
            });
            
            DB::statement("UPDATE users SET role = role_temp");
            
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role_temp');
            });
        } else {
            // For MySQL/PostgreSQL
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'manager', 'inspector') DEFAULT 'inspector'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::connection(null)->getConnection()->getDriverName();
        
        if ($driver === 'sqlite') {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role_temp')->nullable()->after('role');
            });
            
            DB::statement("UPDATE users SET role_temp = role WHERE role IN ('manager', 'inspector')");
            
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role');
            });
            
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['manager', 'inspector'])->default('inspector')->after('email');
            });
            
            DB::statement("UPDATE users SET role = role_temp");
            
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role_temp');
            });
        } else {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('manager', 'inspector') DEFAULT 'inspector'");
        }
    }
};
