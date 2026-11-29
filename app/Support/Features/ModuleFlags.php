<?php

namespace App\Support\Features;

use App\Enums\HrModule;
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

        $feature = $module->featureName();

        if ($enabled) {
            Feature::globally()->activate($feature);

            return;
        }

        Feature::globally()->deactivate($feature);
    }

    /**
     * Drop the stored value so the module falls back to its default.
     */
    public function reset(HrModule $module): void
    {
        Feature::globally()->forget($module->featureName());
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
