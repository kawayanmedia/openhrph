<?php

namespace App\Console\Commands;

use App\Enums\HrModule;
use App\Enums\ModulePreset;
use App\Support\Features\ModuleFlags;
use Illuminate\Console\Command;

class ApplyModulePreset extends Command
{
    protected $signature = 'modules:preset
                            {preset : core, essentials, talent, compliance, or full}';

    protected $description = 'Apply a module preset to this installation';

    public function handle(ModuleFlags $flags): int
    {
        $preset = ModulePreset::tryFromKey((string) $this->argument('preset'));

        if ($preset === null) {
            $this->error('Unknown preset ['.$this->argument('preset').'].');
            $this->line('Available presets: '.implode(', ', array_keys(ModulePreset::options())));

            return self::FAILURE;
        }

        $changed = $flags->applyPreset($preset);

        $pinned = array_values(array_filter(
            HrModule::cases(),
            fn (HrModule $module): bool => $flags->locked($module),
        ));

        if ($pinned !== []) {
            $this->components->warn('Pinned by .env and left unchanged: '.implode(', ', array_map(
                fn (HrModule $module): string => $module->value,
                $pinned,
            )));
        }

        $this->components->info(sprintf(
            '%s preset applied. %d module%s changed.',
            $preset->label(),
            count($changed),
            count($changed) === 1 ? '' : 's',
        ));

        return self::SUCCESS;
    }
}
