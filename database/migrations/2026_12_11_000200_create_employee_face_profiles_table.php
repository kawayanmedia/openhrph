<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One face enrolment profile per employee.
 *
 * Self-enrolments are stored as pending with their capture on the private
 * disk until HR approves them. Approved profiles mirror the provider face id
 * into employees.face_image_uuid for older integrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employee_face_profiles')) {
            return;
        }

        Schema::create('employee_face_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->string('status', 24)->default('pending');
            $table->string('face_id', 64)->nullable();
            $table->string('pending_image_path', 255)->nullable();
            $table->string('source', 24)->default('self');
            $table->decimal('quality', 5, 2)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->timestamp('last_matched_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'employee_id'], 'employee_face_profiles_employee_unique');
            $table->index(['company_id', 'status'], 'employee_face_profiles_status_index');
            $table->index(['company_id', 'face_id'], 'employee_face_profiles_face_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_face_profiles');
    }
};
