<?php

use App\Enums\HrModule;
use App\Enums\ModulePreset;
use App\Exceptions\ModuleDependencyException;
use App\Support\Features\ModuleCatalogue;
use App\Support\Features\ModuleFlags;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('defines every module with a category and no dependency cycles', function (): void {
    $catalogue = app(ModuleCatalogue::class);

    foreach (HrModule::cases() as $module) {
        expect($catalogue->definition($module)->category)->toBe($module->category());
    }

    expect($catalogue->hasCycle())->toBeFalse();
});

it('declares employment as the prerequisite for separation and retirement', function (): void {
    $catalogue = app(ModuleCatalogue::class);

    expect($catalogue->dependencies(HrModule::Separation))->toBe([HrModule::Employment])
        ->and($catalogue->dependencies(HrModule::Retirement))->toBe([HrModule::Employment])
        ->and($catalogue->dependencies(HrModule::Recruitment))->toBe([])
        ->and($catalogue->dependents(HrModule::Employment))
        ->toContain(HrModule::Separation, HrModule::Retirement);
});

it('resolves transitive dependencies and dependents', function (): void {
    $catalogue = app(ModuleCatalogue::class);

    expect($catalogue->transitiveDependencies(HrModule::Separation))->toBe([HrModule::Employment])
        ->and($catalogue->transitiveDependents(HrModule::Employment))
        ->toContain(HrModule::Separation, HrModule::Retirement);
});

it('groups modules by category for the setup screens', function (): void {
    $groups = app(ModuleCatalogue::class)->grouped();

    expect($groups)->toHaveKeys(['people', 'talent', 'operations', 'compliance'])
        ->and(array_sum(array_map(fn (array $group): int => count($group['modules']), $groups)))
        ->toBe(count(HrModule::cases()));
});

it('exposes only the resources owned by a module', function (): void {
    $resources = app(ModuleCatalogue::class)->resources(HrModule::Recruitment);

    expect($resources)->not->toBeEmpty();

    foreach ($resources as $resource) {
        expect($resource::$module)->toBe(HrModule::Recruitment);
    }
});

it('keeps every preset internally consistent with dependencies', function (): void {
    $catalogue = app(ModuleCatalogue::class);

    foreach (ModulePreset::cases() as $preset) {
        $modules = $preset->modules();

        foreach ($modules as $module) {
            $missing = array_values(array_filter(
                $catalogue->transitiveDependencies($module),
                fn (HrModule $dependency): bool => ! in_array($dependency, $modules, true),
            ));

            expect($missing)->toBe([], "{$preset->value} is missing a dependency for {$module->value}");
        }
    }
});

it('enables dependencies when a module is switched on', function (): void {
    $flags = app(ModuleFlags::class);

    $flags->setMany([
        'employment' => false,
        'separation' => false,
    ]);

    $changed = $flags->setWithDependencies(HrModule::Separation, true);

    expect($changed)->toContain(HrModule::Employment, HrModule::Separation)
        ->and($flags->enabled(HrModule::Employment))->toBeTrue()
        ->and($flags->enabled(HrModule::Separation))->toBeTrue();
});

it('refuses to disable a module that enabled modules depend on', function (): void {
    $flags = app(ModuleFlags::class);

    $flags->setWithDependencies(HrModule::Separation, true);

    expect(fn () => $flags->setWithDependencies(HrModule::Employment, false))
        ->toThrow(ModuleDependencyException::class);

    expect($flags->enabled(HrModule::Employment))->toBeTrue();
});

it('cascades to dependents when allowed', function (): void {
    $flags = app(ModuleFlags::class);

    $flags->setWithDependencies(HrModule::Separation, true);
    $flags->setWithDependencies(HrModule::Retirement, true);

    $changed = $flags->setWithDependencies(HrModule::Employment, false, cascade: true);

    expect($changed)->toContain(HrModule::Employment, HrModule::Separation, HrModule::Retirement)
        ->and($flags->enabled(HrModule::Employment))->toBeFalse()
        ->and($flags->enabled(HrModule::Separation))->toBeFalse()
        ->and($flags->enabled(HrModule::Retirement))->toBeFalse();
});

it('applies a preset and records that modules were configured', function (): void {
    $flags = app(ModuleFlags::class);

    expect($flags->configured())->toBeFalse();

    $flags->applyPreset(ModulePreset::Core);

    expect($flags->configured())->toBeTrue();

    foreach (HrModule::cases() as $module) {
        expect($flags->enabled($module))->toBeFalse("{$module->value} should be off for core");
    }

    $flags->applyPreset(ModulePreset::Full);

    foreach (HrModule::cases() as $module) {
        expect($flags->enabled($module))->toBeTrue("{$module->value} should be on for the full suite");
    }
});

it('leaves .env-pinned modules untouched when applying a preset', function (): void {
    config(['features.disabled' => ['recruitment']]);

    $flags = app(ModuleFlags::class);

    $flags->applyPreset(ModulePreset::Full);

    expect($flags->enabled(HrModule::Recruitment))->toBeFalse()
        ->and($flags->enabled(HrModule::Learning))->toBeTrue();
});
