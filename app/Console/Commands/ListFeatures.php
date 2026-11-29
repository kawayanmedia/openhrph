<?php

namespace App\Console\Commands;

use App\Enums\HrModule;
use App\Support\Features\ModuleFlags;
use Illuminate\Console\Command;

class ListFeatures extends Command
{
    protected $signature = 'features:list';

    protected $description = 'List the HR module feature flags, their state and whether .env pins them';

    public function handle(ModuleFlags $flags): int
    {
        $rows = [];

        foreach (HrModule::cases() as $module) {
            $rows[] = [
                $module->value,
                $module->label(),
                $module->featureName(),
                $flags->enabled($module) ? 'enabled' : 'disabled',
                $flags->locked($module) ? '.env' : 'database',
            ];
        }

        $this->table(['Module', 'Label', 'Feature', 'Status', 'Source'], $rows);

        return self::SUCCESS;
    }
}
