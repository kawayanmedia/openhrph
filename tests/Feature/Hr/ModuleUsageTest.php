<?php

use App\Enums\HrModule;
use App\Livewire\Admin\Settings\Settings;
use App\Models\Company;
use App\Models\ModuleUsageRecord;
use App\Models\User;
use App\Support\Features\ModuleFlags;
use App\Support\Features\ModuleUsage;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->company = Company::factory()->create(['name' => 'Usage Co']);

    app(TenantContext::class)->set($this->company->id);

    $this->admin = User::factory()->forCompany($this->company)->create([
        'owner' => true,
    ]);
});

it('records usage when an admin opens a module screen', function (): void {
    $this->actingAs($this->admin);

    $this->withoutVite()
        ->get(route('admin.resource.index', ['resource' => 'job-requisition']))
        ->assertOk();

    $record = ModuleUsageRecord::withoutTenant()
        ->where('company_id', $this->company->id)
        ->where('module', HrModule::Recruitment->value)
        ->first();

    expect($record)->not->toBeNull()
        ->and($record->hit_count)->toBe(1);
});

it('throttles repeated touches within the hour', function (): void {
    $usage = app(ModuleUsage::class);

    $usage->touch(HrModule::Recruitment);
    $usage->touch(HrModule::Recruitment);
    $usage->touch(HrModule::Recruitment);

    $record = ModuleUsageRecord::withoutTenant()
        ->where('company_id', $this->company->id)
        ->where('module', HrModule::Recruitment->value)
        ->first();

    expect($record->hit_count)->toBe(1);
});

it('reports enabled modules without recent usage as idle', function (): void {
    $usage = app(ModuleUsage::class);

    $usage->touch(HrModule::Learning);

    $idle = $usage->idle(90);
    $idleKeys = array_map(fn (HrModule $module): string => $module->value, $idle);

    expect($idleKeys)->not->toContain(HrModule::Learning->value)
        ->and($idleKeys)->toContain(HrModule::Recruitment->value);

    app(ModuleFlags::class)->set(HrModule::Recruitment, false);

    $idleKeys = array_map(fn (HrModule $module): string => $module->value, $usage->idle(90));

    expect($idleKeys)->not->toContain(HrModule::Recruitment->value);
});

it('summarises last use and hit counts', function (): void {
    app(ModuleUsage::class)->touch(HrModule::Performance);

    $summary = app(ModuleUsage::class)->summary();

    expect($summary[HrModule::Performance->value]['hits'])->toBe(1)
        ->and($summary[HrModule::Performance->value]['last_used'])->not->toBeNull()
        ->and($summary[HrModule::Recruitment->value]['last_used'])->toBeNull();
});

it('hides unused modules from the features page and keeps used ones', function (): void {
    app(ModuleUsage::class)->touch(HrModule::Learning);

    $this->actingAs($this->admin);

    Livewire::test(Settings::class, ['page' => 'features'])
        ->call('hideUnusedModules')
        ->assertOk();

    $flags = app(ModuleFlags::class);

    expect($flags->enabled(HrModule::Learning))->toBeTrue()
        ->and($flags->enabled(HrModule::Recruitment))->toBeFalse();
});

it('keeps a prerequisite whose dependent is still in use', function (): void {
    app(ModuleUsage::class)->touch(HrModule::Separation);

    $this->actingAs($this->admin);

    Livewire::test(Settings::class, ['page' => 'features'])
        ->call('hideUnusedModules')
        ->assertOk();

    $flags = app(ModuleFlags::class);

    expect($flags->enabled(HrModule::Employment))->toBeTrue()
        ->and($flags->enabled(HrModule::Separation))->toBeTrue()
        ->and($flags->enabled(HrModule::Recruitment))->toBeFalse();
});

it('reports usage from the artisan command', function (): void {
    app(ModuleUsage::class)->touch(HrModule::Learning);

    $this->artisan('modules:usage')->assertSuccessful();
});
