<?php

namespace App\Console\Commands;

use App\Enums\HrModule;
use App\Support\Features\ModuleCatalogue;
use App\Support\Features\ModuleFlags;
use App\Support\Features\ModuleUsage;
use Illuminate\Console\Command;

class ListModules extends Command
{
    protected $signature = 'modules:list';

    protected $description = 'List the optional HR modules, their category, dependencies and state';

    public function handle(ModuleFlags $flags, ModuleCatalogue $catalogue, ModuleUsage $usage): int
    {
        $rows = [];

        foreach (HrModule::cases() as $module) {
            $dependencies = $catalogue->dependencies($module);
            $dependents = $catalogue->dependents($module);

            $rows[] = [
                $module->value,
                $module->label(),
                $module->category()->label(),
                $flags->enabled($module) ? 'enabled' : 'disabled',
                $flags->locked($module) ? '.env' : 'database',
                $dependencies === [] ? '—' : implode(', ', array_map(fn (HrModule $m): string => $m->label(), $dependencies)),
                $dependents === [] ? '—' : implode(', ', array_map(fn (HrModule $m): string => $m->label(), $dependents)),
                $usage->lastUsed($module)?->diffForHumans() ?? 'never',
            ];
        }

        $this->table(['Module', 'Label', 'Category', 'Status', 'Source', 'Requires', 'Required by', 'Last used'], $rows);

        if (! $flags->configured()) {
            $this->line('This installation has not chosen its modules yet. Run `php artisan modules:preset core` or use Settings → Features.');
        }

        return self::SUCCESS;
    }
}
