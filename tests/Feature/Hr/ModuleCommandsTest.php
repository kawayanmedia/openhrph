<?php

use App\Enums\HrModule;
use App\Support\Features\ModuleFlags;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('applies presets from the command line', function (): void {
    $this->artisan('modules:preset', ['preset' => 'core'])->assertSuccessful();

    $flags = app(ModuleFlags::class);

    expect($flags->configured())->toBeTrue();

    foreach (HrModule::cases() as $module) {
        expect($flags->enabled($module))->toBeFalse("{$module->value} should be off");
    }

    $this->artisan('modules:preset', ['preset' => 'full'])->assertSuccessful();

    foreach (HrModule::cases() as $module) {
        expect($flags->enabled($module))->toBeTrue("{$module->value} should be on");
    }
});

it('rejects an unknown preset', function (): void {
    $this->artisan('modules:preset', ['preset' => 'nope'])->assertFailed();
});

it('enables dependencies when toggling a module on', function (): void {
    app(ModuleFlags::class)->setMany([
        'employment' => false,
        'separation' => false,
    ]);

    $this->artisan('modules:toggle', ['module' => 'separation', 'state' => 'enable'])->assertSuccessful();

    expect(app(ModuleFlags::class)->enabled(HrModule::Employment))->toBeTrue()
        ->and(app(ModuleFlags::class)->enabled(HrModule::Separation))->toBeTrue();
});

it('refuses to disable a prerequisite without a cascade', function (): void {
    app(ModuleFlags::class)->setWithDependencies(HrModule::Separation, true);

    $this->artisan('modules:toggle', ['module' => 'employment', 'state' => 'disable'])->assertFailed();

    expect(app(ModuleFlags::class)->enabled(HrModule::Employment))->toBeTrue();
});

it('cascades when disabling a prerequisite with the flag', function (): void {
    app(ModuleFlags::class)->setWithDependencies(HrModule::Separation, true);

    $this->artisan('modules:toggle', [
        'module' => 'employment',
        'state' => 'disable',
        '--cascade' => true,
    ])->assertSuccessful();

    expect(app(ModuleFlags::class)->enabled(HrModule::Employment))->toBeFalse()
        ->and(app(ModuleFlags::class)->enabled(HrModule::Separation))->toBeFalse();
});

it('rejects toggling an unknown or pinned module', function (): void {
    $this->artisan('modules:toggle', ['module' => 'nope'])->assertFailed();

    config(['features.disabled' => ['compliance']]);

    $this->artisan('modules:toggle', ['module' => 'compliance', 'state' => 'enable'])->assertFailed();

    expect(app(ModuleFlags::class)->enabled(HrModule::Compliance))->toBeFalse();
});

it('lists modules and reports usage', function (): void {
    $this->artisan('modules:list')->assertSuccessful();
    $this->artisan('modules:usage')->assertSuccessful();
});
