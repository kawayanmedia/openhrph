<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Coarse, per-company usage signal for the optional HR modules.
 *
 * It powers advisory "unused module" hints only; it never grants or removes
 * access and is throttled by the recorder so it stays cheap.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('module_usage')) {
            return;
        }

        Schema::create('module_usage', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('company_id');
            $table->string('module');
            $table->timestamp('last_used_at')->nullable();
            $table->unsignedBigInteger('hit_count')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'module']);
            $table->index('last_used_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_usage');
    }
};
