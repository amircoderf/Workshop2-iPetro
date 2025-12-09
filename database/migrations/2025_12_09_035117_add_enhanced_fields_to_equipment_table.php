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
        Schema::table('equipment', function (Blueprint $table) {
            $table->string('equipment_type', 100)->nullable()->after('description');
            $table->string('manufacturer', 255)->nullable()->after('equipment_type');
            $table->string('serial_number', 100)->nullable()->after('manufacturer');
            $table->enum('status', ['active', 'standby', 'out_of_service'])->default('active')->after('serial_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropColumn(['equipment_type', 'manufacturer', 'serial_number', 'status']);
        });
    }
};
