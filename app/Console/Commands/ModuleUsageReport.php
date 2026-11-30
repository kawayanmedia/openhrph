<?php

namespace App\Console\Commands;

use App\Enums\HrModule;
use App\Support\Features\ModuleUsage;
use Illuminate\Console\Command;

class ModuleUsageReport extends Command
{
    protected $signature = 'modules:usage
                            {--days=90 : Consider a module idle after this many days without use}';

    protected $description = 'Show module usage and suggest hiding modules that are not used';

    public function handle(ModuleUsage $usage): int
    {
        $days = max(1, (int) $this->option('days'));
        $summary = $usage->summary();
        $idle = $usage->idle($days);
        $idleKeys = array_map(fn (HrModule $module): string => $module->value, $idle);

        $rows = [];

        foreach (HrModule::cases() as $module) {
            $rows[] = [
                $module->value,
                $module->label(),
                $summary[$module->value]['last_used']?->diffForHumans() ?? 'never',
                $summary[$module->value]['hits'],
                in_array($module->value, $idleKeys, true) ? 'unused' : 'in use',
            ];
        }

        $this->table(['Module', 'Label', 'Last used', 'Hits', 'Hint'], $rows);

        if ($idle !== []) {
            $this->components->warn(sprintf(
                '%d enabled module%s not used in %d days. Review Settings → Features to hide them.',
                count($idle),
                count($idle) === 1 ? ' is' : 's are',
                $days,
            ));
        } else {
            $this->components->info('Every enabled module has recent usage.');
        }

        return self::SUCCESS;
    }
}
