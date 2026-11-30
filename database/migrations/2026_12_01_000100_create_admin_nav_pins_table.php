<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user pinned admin navigation entries.
 *
 * Only the stable menu key is stored; the label and URL are resolved against
 * the filtered menu so a pin disappears when its module or permission goes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admin_nav_pins')) {
            return;
        }

        Schema::create('admin_nav_pins', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('company_id');
            $table->unsignedInteger('user_id');
            $table->string('item_key');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'user_id', 'item_key']);
            $table->index(['company_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_nav_pins');
    }
};
