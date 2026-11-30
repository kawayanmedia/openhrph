<?php

namespace App\Support\Features;

use App\Enums\HrModule;
use App\Enums\ModulePreset;
use App\Events\Modules\ModuleStateChanged;
use App\Exceptions\ModuleDependencyException;
use App\Support\Installation\Installation;
use Illuminate\Database\QueryException;
use Laravel\Pennant\Feature;
use LogicException;

/**
 * Reads and writes the installation-wide HR module flags.
 *
 * The flags use Pennant's global scope, so a module switch applies to every
 * company in the installation rather than to the signed-in user. Modules can
 * also be pinned from `.env` with `HR_MODULES_DISABLED` / `HR_MODULES_ENABLED`;
 * an environment override always wins over the stored value.
 */
final class ModuleFlags
{
    public function __construct(private readonly ModuleCatalogue $catalogue) {}

    public function enabled(HrModule $module): bool
    {
        return $this->override($module) ?? $this->stored($module);
    }

    public function disabled(HrModule $module): bool
    {
        return ! $this->enabled($module);
    }

    /**
     * The `.env` override for a module, or null when storage decides.
     */
    public function override(HrModule $module): ?bool
    {
        if (in_array($module->value, (array) config('features.disabled', []), true)) {
            return false;
        }

        if (in_array($module->value, (array) config('features.enabled', []), true)) {
            return true;
        }

        return null;
    }

    /**
     * Whether `.env` pins this module, so runtime toggles cannot change it.
     */
    public function locked(HrModule $module): bool
    {
        return $this->override($module) !== null;
    }

    /**
     * The state of every module, keyed by module value.
     *
     * @return array<string, bool>
     */
    public function all(): array
    {
        $states = [];

        foreach (HrModule::cases() as $module) {
            $states[$module->value] = $this->enabled($module);
        }

        return $states;
    }

    public function set(HrModule $module, bool $enabled): void
    {
        if ($this->locked($module)) {
            throw new LogicException(sprintf(
                'The [%s] module is pinned by HR_MODULES_DISABLED / HR_MODULES_ENABLED in .env.',
                $module->value,
            ));
        }

        $this->write($module, $enabled);

        $this->flush();

        ModuleStateChanged::dispatch($module, $enabled);
    }

    /**
     * Write several module states in one pass, skipping `.env`-pinned modules.
     *
     * @param  array<string, bool>  $states  module value => enabled
     * @return array<int, HrModule> modules actually written
     */
    public function setMany(array $states): array
    {
        $changed = [];

        foreach ($states as $key => $enabled) {
            $module = HrModule::tryFrom((string) $key);

            if ($module === null || $this->locked($module) || $this->enabled($module) === (bool) $enabled) {
                continue;
            }

            $this->write($module, (bool) $enabled);
            $changed[] = $module;
        }

        if ($changed !== []) {
            $this->flush();
            ModuleStateChanged::dispatch(null, true);
        }

        return $changed;
    }

    /**
     * Switch a module on or off, resolving its dependencies.
     *
     * Enabling also enables every prerequisite. Disabling a module that other
     * enabled modules depend on throws unless `$cascade` is true, in which case
     * the dependents are disabled too.
     *
     * @return array<int, HrModule> modules actually written
     */
    public function setWithDependencies(HrModule $module, bool $enabled, bool $cascade = false): array
    {
        if ($this->locked($module)) {
            throw new LogicException(sprintf(
                'The [%s] module is pinned by HR_MODULES_DISABLED / HR_MODULES_ENABLED in .env.',
                $module->value,
            ));
        }

        $changed = [];
        $toWrite = [];

        if ($enabled) {
            $toWrite = [$module, ...$this->catalogue->transitiveDependencies($module)];
        } else {
            $dependents = array_values(array_filter(
                $this->catalogue->transitiveDependents($module),
                fn (HrModule $candidate): bool => $this->enabled($candidate) && ! $this->locked($candidate),
            ));

            if ($dependents !== [] && ! $cascade) {
                throw new ModuleDependencyException($module, $dependents);
            }

            if ($dependents !== []) {
                $toWrite = $dependents;
            }

            $toWrite[] = $module;
        }

        foreach ($toWrite as $candidate) {
            if ($this->locked($candidate) || $this->enabled($candidate) === $enabled) {
                continue;
            }

            $this->write($candidate, $enabled);
            $changed[] = $candidate;
        }

        if ($changed !== []) {
            $this->flush();
            ModuleStateChanged::dispatch($module, $enabled);
        }

        return $changed;
    }

    /**
     * Apply a preset and record that the installation has chosen its modules.
     *
     * @return array<int, HrModule> modules actually written
     */
    public function applyPreset(ModulePreset $preset): array
    {
        $wanted = array_fill_keys(
            array_map(fn (HrModule $module): string => $module->value, $preset->modules()),
            true,
        );

        $states = [];

        foreach (HrModule::cases() as $module) {
            $states[$module->value] = isset($wanted[$module->value]);
        }

        $changed = $this->setMany($states);

        $this->markConfigured();

        return $changed;
    }

    /**
     * Whether an admin has chosen the installation's optional modules.
     */
    public function configured(): bool
    {
        return Installation::get(Installation::KEY_MODULES_CONFIGURED_AT) !== null;
    }

    public function markConfigured(): void
    {
        Installation::set(Installation::KEY_MODULES_CONFIGURED_AT, now()->toDateTimeString());
    }

    /**
     * The enabled modules that would be orphaned by disabling this module.
     *
     * @return array<int, HrModule>
     */
    public function blockingDependents(HrModule $module): array
    {
        return array_values(array_filter(
            $this->catalogue->transitiveDependents($module),
            fn (HrModule $candidate): bool => $this->enabled($candidate),
        ));
    }

    /**
     * Drop the stored value so the module falls back to its default.
     */
    public function reset(HrModule $module): void
    {
        if ($this->locked($module)) {
            throw new LogicException(sprintf(
                'The [%s] module is pinned by HR_MODULES_DISABLED / HR_MODULES_ENABLED in .env.',
                $module->value,
            ));
        }

        Feature::globally()->forget($module->featureName());

        $this->flush();
    }

    protected function write(HrModule $module, bool $enabled): void
    {
        $feature = $module->featureName();

        if ($enabled) {
            Feature::globally()->activate($feature);

            return;
        }

        Feature::globally()->deactivate($feature);
    }

    protected function flush(): void
    {
        Feature::flushCache();
        ModuleCatalogue::flush();
    }

    protected function stored(HrModule $module): bool
    {
        try {
            return (bool) Feature::globally()->active($module->featureName());
        } catch (QueryException) {
            // The application can boot before `features` has been migrated,
            // for example during `artisan package:discover` in CI. Modules
            // default to enabled until a value is stored.
            return true;
        }
    }
}
