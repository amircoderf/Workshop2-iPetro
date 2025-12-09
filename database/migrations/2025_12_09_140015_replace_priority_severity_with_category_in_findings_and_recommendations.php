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
        // Update findings table - modify existing category to enum (severity already removed)
        Schema::table('findings', function (Blueprint $table) {
            $table->dropColumn('category');
        });
        
        Schema::table('findings', function (Blueprint $table) {
            $table->enum('category', ['internal', 'external'])->after('description');
        });

        // Update recommendations table - drop priority and category
        Schema::table('recommendations', function (Blueprint $table) {
            $table->dropColumn(['priority', 'category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert findings table
        Schema::table('findings', function (Blueprint $table) {
            $table->dropColumn('category');
            $table->string('severity')->nullable()->after('description');
        });

        // Revert recommendations table
        Schema::table('recommendations', function (Blueprint $table) {
            $table->string('priority')->nullable()->after('description');
            $table->string('category')->nullable()->after('priority');
        });
    }
};
