<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employee self-service requests for employment certificates.
 *
 * A certificate may only be downloaded after an authorised HR user approves
 * the request, so the approval and issued certificate details live here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employment_certificate_requests')) {
            return;
        }

        Schema::create('employment_certificate_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->string('type', 48);
            $table->text('purpose');
            $table->string('status', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('certificate_number', 64)->nullable();
            $table->date('issued_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'employee_id', 'status']);
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employment_certificate_requests');
    }
};
