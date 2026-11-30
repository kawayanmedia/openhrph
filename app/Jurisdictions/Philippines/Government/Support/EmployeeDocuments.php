<?php

namespace App\Jurisdictions\Philippines\Government\Support;

use App\Models\Employee;
use App\Sectors\SectorManager;

/**
 * The printed Government forms available for one employee record.
 *
 * Kept out of the shared Blade view so the sector rule lives with the
 * Government module; a Private installation gets an empty toolbar.
 */
final class EmployeeDocuments
{
    /**
     * @return list<array{label: string, route: string}>
     */
    public static function links(Employee $employee): array
    {
        if (! app(SectorManager::class)->isGovernment((int) $employee->company_id)) {
            return [];
        }

        return [
            ['label' => 'PDS (CS Form 212)', 'route' => 'admin.documents.pds'],
            ['label' => 'Service record', 'route' => 'admin.documents.service-record'],
            ['label' => 'Leave certification', 'route' => 'admin.documents.leave-certification'],
            ['label' => 'Statement of leave', 'route' => 'admin.documents.statement-of-leave'],
        ];
    }
}
