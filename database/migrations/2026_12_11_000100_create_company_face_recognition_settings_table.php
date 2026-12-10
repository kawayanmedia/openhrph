<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-company face recognition configuration and provider credentials.
 *
 * Credentials are stored in the encrypted `credentials` column, never in the
 * shared settings table, because they are secrets.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('company_face_recognition_settings')) {
            return;
        }

        Schema::create('company_face_recognition_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('company_id')->unique();
            $table->boolean('enabled')->default(false);
            $table->string('driver', 32)->default('rekognition');
            $table->string('region', 64)->nullable();
            $table->longText('credentials')->nullable();
            $table->boolean('use_default_credentials')->default(false);
            $table->string('collection_prefix', 40)->default('openhr');
            $table->unsignedTinyInteger('match_threshold')->default(90);
            $table->boolean('liveness_enabled')->default(true);
            $table->json('options')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_face_recognition_settings');
    }
};
