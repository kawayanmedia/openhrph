<?php

namespace App\Support\Features;

use App\Enums\HrModule;
use App\Models\ModuleUsageRecord;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Records and reports coarse module usage for advisory hints.
 *
 * Writes are throttled to one update per module per hour so a busy screen
 * cannot turn a read into a write storm.
 */
final class ModuleUsage
{
    public function __construct(
        private readonly ModuleFlags $flags,
        private readonly TenantContext $tenant,
    ) {}

    public function touch(HrModule $module, ?int $companyId = null): void
    {
        $companyId ??= $this->tenant->id();

        if ($companyId === null || ! Schema::hasTable('module_usage')) {
            return;
        }

        $record = ModuleUsageRecord::withoutTenant()
            ->firstOrNew(['company_id' => $companyId, 'module' => $module->value]);

        if ($record->exists && $record->last_used_at !== null && $record->last_used_at->gt(now()->subHour())) {
            return;
        }

        $record->last_used_at = now();
        $record->hit_count = (int) $record->hit_count + 1;
        $record->save();
    }

    public function lastUsed(HrModule $module, ?int $companyId = null): ?Carbon
    {
        $companyId ??= $this->tenant->id();

        if ($companyId === null || ! Schema::hasTable('module_usage')) {
            return null;
        }

        $value = ModuleUsageRecord::withoutTenant()
            ->where('company_id', $companyId)
            ->where('module', $module->value)
            ->value('last_used_at');

        return $value === null ? null : Carbon::parse($value);
    }

    /**
     * Enabled modules that have never been used, or not since the threshold.
     *
     * @return array<int, HrModule>
     */
    public function idle(int $days = 90, ?int $companyId = null): array
    {
        $threshold = now()->subDays($days);

        return array_values(array_filter(
            HrModule::cases(),
            function (HrModule $module) use ($threshold, $companyId): bool {
                if ($this->flags->disabled($module)) {
                    return false;
                }

                $lastUsed = $this->lastUsed($module, $companyId);

                return $lastUsed === null || $lastUsed->lt($threshold);
            },
        ));
    }

    /**
     * @return array<string, array{last_used: Carbon|null, hits: int}>
     */
    public function summary(?int $companyId = null): array
    {
        $companyId ??= $this->tenant->id();

        $records = $companyId === null || ! Schema::hasTable('module_usage')
            ? collect()
            : ModuleUsageRecord::withoutTenant()
                ->where('company_id', $companyId)
                ->get()
                ->keyBy('module');

        $summary = [];

        foreach (HrModule::cases() as $module) {
            $record = $records->get($module->value);

            $summary[$module->value] = [
                'last_used' => $record?->last_used_at,
                'hits' => (int) ($record?->hit_count ?? 0),
            ];
        }

        return $summary;
    }
}
