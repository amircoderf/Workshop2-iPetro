<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photo_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('photo_id')->constrained()->onDelete('cascade');
            $table->foreignId('finding_id')->nullable()->constrained()->onDelete('set null');
            $table->text('custom_finding')->nullable();
            $table->foreignId('recommendation_id')->nullable()->constrained()->onDelete('set null');
            $table->text('custom_recommendation')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photo_reports');
    }
};