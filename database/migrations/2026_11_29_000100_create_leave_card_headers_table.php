<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The per-employee CSC leave card header.
 *
 * `leave_card` (singular) is the ledger the leave-forms and dtr-pdf services
 * post earnings and absences to; `leave_cards` is the card header edited on the
 * Government → Leave Cards screen. The header only existed in imported
 * databases, so a fresh installation had no table for that screen.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('leave_cards')) {
            Schema::create('leave_cards', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->unsignedBigInteger('employee_id');
                $table->string('name', 128)->nullable();
                $table->string('code', 32)->nullable();
                $table->string('account_number', 32)->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['company_id', 'employee_id'], 'leave_cards_company_employee_index');
            });
        } elseif (! Schema::hasColumn('leave_cards', 'company_id')) {
            Schema::table('leave_cards', function (Blueprint $table): void {
                $table->unsignedBigInteger('company_id')->nullable()->index();
            });
        }

        $this->backfillCompanies();
    }

    public function down(): void
    {
        if (Schema::hasTable('leave_cards') && Schema::hasColumn('leave_cards', 'company_id')) {
            Schema::table('leave_cards', function (Blueprint $table): void {
                $table->dropIndex(['company_id']);
                $table->dropColumn('company_id');
            });
        }
    }

    /**
     * Every legacy card belongs to the company of its employee.
     */
    private function backfillCompanies(): void
    {
        if (! Schema::hasTable('employees')) {
            return;
        }

        DB::table('leave_cards')
            ->whereNull('company_id')
            ->orderBy('id')
            ->chunkById(500, function ($cards): void {
                foreach ($cards as $card) {
                    $companyId = DB::table('employees')
                        ->where('id', $card->employee_id)
                        ->value('company_id');

                    if ($companyId !== null) {
                        DB::table('leave_cards')
                            ->where('id', $card->id)
                            ->update(['company_id' => $companyId]);
                    }
                }
            });
    }
};
