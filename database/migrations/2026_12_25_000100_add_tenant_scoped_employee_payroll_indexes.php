<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add targeted composite indexes for tenant-scoped employee and payroll lookups.
 * Indexes are checked by name to tolerate a partially provisioned schema.
 */
return new class extends Migration
{
    private array $indexes = [
        'employees' => [
            'employees_company_employee_number_index' => ['company_id', 'employee_number'],
        ],
        'payroll_dates' => [
            'payroll_dates_company_group_date_index' => ['company_id', 'payroll_group_id', 'payroll_date'],
        ],
        'payrolls' => [
            'payrolls_company_status_date_index' => ['company_id', 'status', 'payroll_date'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existingNames = array_column(Schema::getIndexes($tableName), 'name');

            foreach ($indexes as $indexName => $columns) {
                if (in_array($indexName, $existingNames, true) || ! $this->hasAllColumns($tableName, $columns)) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName): void {
                    $table->index($columns, $indexName);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existingNames = array_column(Schema::getIndexes($tableName), 'name');

            foreach (array_keys($indexes) as $indexName) {
                if (! in_array($indexName, $existingNames, true)) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                    $table->dropIndex($indexName);
                });
            }
        }
    }

    private function hasAllColumns(string $tableName, array $columns): bool
    {
        $existingColumns = array_column(Schema::getColumns($tableName), 'name');

        foreach ($columns as $column) {
            if (! in_array($column, $existingColumns, true)) {
                return false;
            }
        }

        return true;
    }
};
