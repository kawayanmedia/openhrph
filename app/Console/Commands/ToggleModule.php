<?php

namespace App\Console\Commands;

use App\Enums\HrModule;
use App\Exceptions\ModuleDependencyException;
use App\Support\Features\ModuleCatalogue;
use App\Support\Features\ModuleFlags;
use Illuminate\Console\Command;

class ToggleModule extends Command
{
    protected $signature = 'modules:toggle
                            {module : Module key, for example recruitment}
                            {state=toggle : enable, disable or toggle}
                            {--cascade : Also disable modules that depend on this one}';

    protected $description = 'Enable or disable an HR module, resolving its dependencies';

    public function handle(ModuleFlags $flags, ModuleCatalogue $catalogue): int
    {
        $module = HrModule::tryFrom((string) $this->argument('module'));

        if ($module === null) {
            $this->error('Unknown module ['.$this->argument('module').'].');
            $this->line('Available modules: '.implode(', ', array_keys(HrModule::options())));

            return self::FAILURE;
        }

        if ($flags->locked($module)) {
            $this->components->warn(sprintf(
                '%s is pinned by HR_MODULES_DISABLED / HR_MODULES_ENABLED in .env. Change the environment value instead.',
                $module->label(),
            ));

            return self::FAILURE;
        }

        $state = strtolower(trim((string) $this->argument('state')));

        $enabled = match ($state) {
            'enable', 'enabled', 'on', '1', 'true' => true,
            'disable', 'disabled', 'off', '0', 'false' => false,
            'toggle' => $flags->disabled($module),
            default => null,
        };

        if ($enabled === null) {
            $this->error('Unknown state ['.$state.']. Use enable, disable or toggle.');

            return self::FAILURE;
        }

        try {
            $changed = $flags->setWithDependencies($module, $enabled, (bool) $this->option('cascade'));
        } catch (ModuleDependencyException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($enabled) {
            $dependencies = $catalogue->transitiveDependencies($module);

            if ($dependencies !== []) {
                $this->line('Also enabled: '.implode(', ', array_map(
                    fn (HrModule $dependency): string => $dependency->value,
                    $dependencies,
                )));
            }
        }

        $this->components->info(sprintf(
            '%s module is now %s. %d module%s changed.',
            $module->label(),
            $flags->enabled($module) ? 'enabled' : 'disabled',
            count($changed),
            count($changed) === 1 ? '' : 's',
        ));

        return self::SUCCESS;
    }
}
