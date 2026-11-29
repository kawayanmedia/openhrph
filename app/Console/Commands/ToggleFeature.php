<?php

namespace App\Console\Commands;

use App\Enums\HrModule;
use App\Support\Features\ModuleFlags;
use Illuminate\Console\Command;

class ToggleFeature extends Command
{
    protected $signature = 'features:toggle
                            {module : Module key, for example recruitment}
                            {state=toggle : enable, disable, toggle, or reset}';

    protected $description = 'Enable, disable, toggle, or reset an HR module feature flag for the installation';

    public function handle(ModuleFlags $flags): int
    {
        $module = HrModule::tryFrom((string) $this->argument('module'));

        if ($module === null) {
            $this->error('Unknown module ['.$this->argument('module').'].');
            $this->line('Available modules: '.implode(', ', array_keys(HrModule::options())));

            return self::FAILURE;
        }

        $state = strtolower(trim((string) $this->argument('state')));

        if ($flags->locked($module) && $state !== 'reset') {
            $this->components->warn(sprintf(
                '%s is pinned by HR_MODULES_DISABLED / HR_MODULES_ENABLED in .env. Change the environment value instead.',
                $module->label(),
            ));

            return self::FAILURE;
        }

        if ($state === 'reset') {
            $flags->reset($module);
        } elseif (in_array($state, ['enable', 'enabled', 'on', '1', 'true'], true)) {
            $flags->set($module, true);
        } elseif (in_array($state, ['disable', 'disabled', 'off', '0', 'false'], true)) {
            $flags->set($module, false);
        } elseif ($state === 'toggle') {
            $flags->set($module, $flags->disabled($module));
        } else {
            $this->error('Unknown state ['.$state.']. Use enable, disable, toggle, or reset.');

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            '%s module is now %s.',
            $module->label(),
            $flags->enabled($module) ? 'enabled' : 'disabled',
        ));

        return self::SUCCESS;
    }
}
