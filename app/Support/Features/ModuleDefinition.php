<?php

namespace App\Support\Features;

use App\Enums\HrModule;
use App\Enums\ModuleCategory;

/**
 * The resolved metadata for one optional HR module.
 */
final readonly class ModuleDefinition
{
    /**
     * @param  array<int, HrModule>  $dependencies
     */
    public function __construct(
        public HrModule $module,
        public ModuleCategory $category,
        public array $dependencies,
    ) {}

    public function hasDependencies(): bool
    {
        return $this->dependencies !== [];
    }

    /**
     * @return array<int, string>
     */
    public function dependencyLabels(): array
    {
        return array_map(fn (HrModule $module): string => $module->label(), $this->dependencies);
    }
}
