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
        // Users table
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->enum('role', ['admin', 'manager', 'inspector'])->default('inspector');
            $table->string('qualification')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        // // Password reset tokens table
        // Schema::create('password_reset_tokens', function (Blueprint $table) {
        //     $table->string('email')->primary();
        //     $table->string('token');
        //     $table->timestamp('created_at')->nullable();
        // });

        // Sessions table
        // Schema::create('sessions', function (Blueprint $table) {
        //     $table->string('id')->primary();
        //     $table->foreignId('user_id')->nullable()->index();
        //     $table->string('ip_address', 45)->nullable();
        //     $table->text('user_agent')->nullable();
        //     $table->longText('payload');
        //     $table->integer('last_activity')->index();
        // });

        // // Cache table
        // Schema::create('cache', function (Blueprint $table) {
        //     $table->string('key')->primary();
        //     $table->mediumText('value');
        //     $table->integer('expiration');
        // });

        // // Cache locks table
        // Schema::create('cache_locks', function (Blueprint $table) {
        //     $table->string('key')->primary();
        //     $table->string('owner');
        //     $table->integer('expiration');
        // });

        // // Jobs table
        // Schema::create('jobs', function (Blueprint $table) {
        //     $table->id();
        //     $table->string('queue')->index();
        //     $table->longText('payload');
        //     $table->unsignedTinyInteger('attempts');
        //     $table->unsignedInteger('reserved_at')->nullable();
        //     $table->unsignedInteger('available_at');
        //     $table->unsignedInteger('created_at');
        // });

        // // Job batches table
        // Schema::create('job_batches', function (Blueprint $table) {
        //     $table->string('id')->primary();
        //     $table->string('name');
        //     $table->integer('total_jobs');
        //     $table->integer('pending_jobs');
        //     $table->integer('failed_jobs');
        //     $table->longText('failed_job_ids');
        //     $table->mediumText('options')->nullable();
        //     $table->integer('cancelled_at')->nullable();
        //     $table->integer('created_at');
        //     $table->integer('finished_at')->nullable();
        // });

        // // Failed jobs table
        // Schema::create('failed_jobs', function (Blueprint $table) {
        //     $table->id();
        //     $table->string('uuid')->unique();
        //     $table->text('connection');
        //     $table->text('queue');
        //     $table->longText('payload');
        //     $table->longText('exception');
        //     $table->timestamp('failed_at')->useCurrent();
        // });

        // // Personal access tokens table
        // Schema::create('personal_access_tokens', function (Blueprint $table) {
        //     $table->id();
        //     $table->morphs('tokenable');
        //     $table->text('name');
        //     $table->string('token', 64)->unique();
        //     $table->text('abilities')->nullable();
        //     $table->timestamp('last_used_at')->nullable();
        //     $table->timestamp('expires_at')->nullable();
        //     $table->timestamps();
            
        //     $table->index('expires_at');
        // });

        // Plants table
        Schema::create('plants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('location');
            $table->text('address')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // Equipment table
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('tag_no')->unique();
            $table->text('description');
            $table->string('equipment_type', 100)->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->enum('status', ['active', 'standby', 'out_of_service'])->default('active');
            $table->string('dosh_reg_no');
            $table->foreignId('plant_id')->constrained()->onDelete('cascade');
            $table->timestamps();
        });

        // Equipment photos table
        Schema::create('equipment_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained()->onDelete('cascade');
            $table->string('filename');
            $table->string('path');
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        // Inspections table
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->string('report_no');
            $table->date('report_date');
            $table->date('due_date');
            $table->foreignId('inspector_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('manager_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('equipment_id')->constrained()->onDelete('cascade');
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected'])->default('draft');
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        // Photos table
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_id')->constrained()->onDelete('cascade');
            $table->integer('photo_group')->default(1);
            $table->integer('group_position')->default(1);
            $table->string('filename');
            $table->string('path');
            $table->string('caption')->nullable();
            $table->date('date_taken');
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        // Findings table
        Schema::create('findings', function (Blueprint $table) {
            $table->id();
            $table->text('description');
            $table->string('category', 20)->nullable();
            $table->boolean('is_predefined')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Recommendations table
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->text('description');
            $table->boolean('is_predefined')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Photo reports table
        Schema::create('photo_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('photo_id')->constrained()->onDelete('cascade');
            $table->foreignId('finding_id')->nullable()->constrained()->onDelete('set null');
            $table->text('custom_finding')->nullable();
            $table->foreignId('recommendation_id')->nullable()->constrained()->onDelete('set null');
            $table->text('custom_recommendation')->nullable();
            $table->enum('category', ['external', 'internal', 'other'])->nullable()->default('external');
            $table->timestamps();
        });

        // Actvity log table
        Schema::create('activity', function (Blueprint $table) {
            $table->id();
            $table->string('action');
            $table->text('details')->nullable();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->timestamps();
        });

        Schema::create('rejection_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('reason');
            $table->timestamps();
        });

        Schema::create('inspection_rejection_reason', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_id')->constrained()->onDelete('cascade');
            $table->foreignId('rejection_reason_id')->constrained()->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('photo_reports');
        Schema::dropIfExists('inspection_rejection_reason');
        Schema::dropIfExists('recommendations');
        Schema::dropIfExists('rejection_reasons');
        Schema::dropIfExists('findings');
        Schema::dropIfExists('photos');
        Schema::dropIfExists('inspections');
        Schema::dropIfExists('equipment_photos');
        Schema::dropIfExists('equipment');
        Schema::dropIfExists('plants');
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('activity');
        Schema::dropIfExists('users');
    }
};
