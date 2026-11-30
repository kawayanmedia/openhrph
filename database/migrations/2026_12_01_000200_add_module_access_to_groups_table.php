<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional per-group restriction of the installation's enabled HR modules.
 *
 * A null or empty value keeps the current behaviour: the group may use every
 * module the installation has switched on.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('groups') || Schema::hasColumn('groups', 'module_access')) {
            return;
        }

        Schema::table('groups', function (Blueprint $table): void {
            $table->json('module_access')->nullable()->after('permissions');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('groups') || ! Schema::hasColumn('groups', 'module_access')) {
            return;
        }

        Schema::table('groups', function (Blueprint $table): void {
            $table->dropColumn('module_access');
        });
    }
};
