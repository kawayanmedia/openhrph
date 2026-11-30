<?php

namespace App\Support\Features;

use App\Enums\HrModule;
use App\Enums\ModuleCategory;
use App\Livewire\Admin\Resource;
use App\Livewire\Admin\Support\ResourceRegistry;

/**
 * The single source of truth for module metadata.
 *
 * Dependencies live on the {@see HrModule} enum; this class resolves them into
 * definitions and answers the questions the menu, setup wizard, Features page
 * and commands ask: what depends on what, which resources belong to a module,
 * and whether the dependency graph is sound.
 */
final class ModuleCatalogue
{
    /**
     * @var array<string, ModuleDefinition>|null
     */
    private static ?array $definitions = null;

    /**
     * @return array<string, ModuleDefinition>
     */
    public function definitions(): array
    {
        return self::$definitions ??= collect(HrModule::cases())
            ->mapWithKeys(fn (HrModule $module): array => [
                $module->value => new ModuleDefinition(
                    module: $module,
                    category: $module->category(),
                    dependencies: $module->dependsOn(),
                ),
            ])
            ->all();
    }

    public function definition(HrModule $module): ModuleDefinition
    {
        return $this->definitions()[$module->value];
    }

    /**
     * @return array<int, HrModule>
     */
    public function dependencies(HrModule $module): array
    {
        return $module->dependsOn();
    }

    /**
     * Every direct and indirect prerequisite of a module, dependencies first.
     *
     * @return array<int, HrModule>
     */
    public function transitiveDependencies(HrModule $module): array
    {
        $resolved = [];

        $walk = function (HrModule $current) use (&$walk, &$resolved): void {
            foreach ($current->dependsOn() as $dependency) {
                if (isset($resolved[$dependency->value])) {
                    continue;
                }

                $walk($dependency);

                $resolved[$dependency->value] = $dependency;
            }
        };

        $walk($module);

        return array_values($resolved);
    }

    /**
     * Modules that declare this module as a direct dependency.
     *
     * @return array<int, HrModule>
     */
    public function dependents(HrModule $module): array
    {
        return array_values(array_filter(
            HrModule::cases(),
            fn (HrModule $candidate): bool => in_array($module, $candidate->dependsOn(), true),
        ));
    }

    /**
     * Every direct and indirect dependent of a module.
     *
     * @return array<int, HrModule>
     */
    public function transitiveDependents(HrModule $module): array
    {
        $resolved = [];

        $walk = function (HrModule $current) use (&$walk, &$resolved): void {
            foreach ($this->dependents($current) as $dependent) {
                if (isset($resolved[$dependent->value])) {
                    continue;
                }

                $resolved[$dependent->value] = $dependent;
                $walk($dependent);
            }
        };

        $walk($module);

        return array_values($resolved);
    }

    /**
     * The admin resource classes owned by a module.
     *
     * @return array<int, class-string<resource>>
     */
    public function resources(HrModule $module): array
    {
        return array_values(array_filter(
            ResourceRegistry::available(),
            fn (string $class): bool => ($class::$module ?? null) === $module,
        ));
    }

    /**
     * Modules grouped by category for the setup wizard and Features page.
     *
     * @return array<string, array{category: ModuleCategory, modules: array<int, HrModule>}>
     */
    public function grouped(): array
    {
        $groups = [];

        foreach (HrModule::cases() as $module) {
            $category = $module->category();

            $groups[$category->value] ??= ['category' => $category, 'modules' => []];
            $groups[$category->value]['modules'][] = $module;
        }

        return $groups;
    }

    /**
     * Whether the declared dependency graph contains a cycle.
     */
    public function hasCycle(): bool
    {
        $visiting = [];
        $visited = [];

        $walk = function (HrModule $module) use (&$walk, &$visiting, &$visited): bool {
            if (isset($visiting[$module->value])) {
                return true;
            }

            if (isset($visited[$module->value])) {
                return false;
            }

            $visiting[$module->value] = true;

            foreach ($module->dependsOn() as $dependency) {
                if ($walk($dependency)) {
                    return true;
                }
            }

            unset($visiting[$module->value]);
            $visited[$module->value] = true;

            return false;
        };

        foreach (HrModule::cases() as $module) {
            if ($walk($module)) {
                return true;
            }
        }

        return false;
    }

    public static function flush(): void
    {
        self::$definitions = null;
    }
}
