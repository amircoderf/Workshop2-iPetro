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
            $table->foreignId('parent_photo_id')->nullable()->after('inspection_id')->constrained('photos')->onDelete('cascade');
            $table->integer('sub_order')->default(0)->after('order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->dropForeign(['parent_photo_id']);
            $table->dropColumn('parent_photo_id');
            $table->dropColumn('sub_order');
        });
    }
};
