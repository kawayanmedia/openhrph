<?php

namespace App\Providers;

use App\Enums\HrModule;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;

class FeatureFlagServiceProvider extends ServiceProvider
{
    /**
     * Define the installation-wide feature flags.
     *
     * The closures take no scope argument, so Pennant resolves them through
     * the global scope used by `ModuleFlags`.
     */
    public function boot(): void
    {
        foreach (HrModule::cases() as $module) {
            Feature::define($module->featureName(), fn (): bool => true);
        }
    }
}
