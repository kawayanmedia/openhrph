<?php

namespace App\Jurisdictions\Philippines\Government\Support;

use App\Livewire\Admin\Actions\Action;
use App\Livewire\Admin\Actions\Government\PrintLeaveApplication;
use App\Sectors\SectorManager;
use Illuminate\Http\Request;

/**
 * Extra row actions a Government agency sees on shared admin resources.
 *
 * The shared resources stay sector-neutral; this class is the place where the
 * Government rule is applied.
 */
final class GovernmentActions
{
    /**
     * @return list<Action>
     */
    public static function leaveRequest(Request $request): array
    {
        $companyId = (int) ($request->user()?->company_id ?? 0);

        if ($companyId === 0 || ! app(SectorManager::class)->isGovernment($companyId)) {
            return [];
        }

        return [new PrintLeaveApplication];
    }
}
