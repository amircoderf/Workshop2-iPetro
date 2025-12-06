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
        Schema::table('photos', function (Blueprint $table) {
            // Remove parent_photo_id as we're changing the approach
            $table->dropForeign(['parent_photo_id']);
            $table->dropColumn('parent_photo_id');
            
            // Add photo_group and group_position
            $table->integer('photo_group')->after('inspection_id')->default(1);
            $table->integer('group_position')->after('photo_group')->default(1); // 1, 2, or 3 for position within group
            
            // Remove sub_order as it's no longer needed
            $table->dropColumn('sub_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->dropColumn('photo_group');
            $table->dropColumn('group_position');
            
            $table->foreignId('parent_photo_id')->nullable()->constrained('photos')->onDelete('cascade');
            $table->integer('sub_order')->default(0);
        });
    }
};
