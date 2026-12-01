<?php

use App\Enums\HrModule;
use App\Livewire\Admin\Settings\Settings;
use App\Livewire\Admin\Setup\Modules;
use App\Models\Company;
use App\Models\Group;
use App\Models\User;
use App\Support\Features\ModuleFlags;
use App\Support\Installation\Installation;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->company = Company::factory()->create(['name' => 'Setup Co']);

    app(TenantContext::class)->set($this->company->id);

    $this->admin = User::factory()->forCompany($this->company)->create([
        'owner' => true,
    ]);
});

it('lets a non-owner review but not change installation modules', function (): void {
    $group = Group::factory()->create([
        'company_id' => $this->company->id,
        'permissions' => ['Company Settings' => true],
    ]);

    $manager = User::factory()->forCompany($this->company)->create([
        'group_id' => $group->id,
        'owner' => false,
    ]);

    $this->actingAs($manager);

    $this->withoutVite()
        ->get(route('admin.setup.modules'))
        ->assertOk()
        ->assertSee('Only a company owner or platform administrator');

    // The request middleware clears the tenant context in its finally block.
    app(TenantContext::class)->set($this->company->id);

    Livewire::test(Modules::class)
        ->call('applyPreset', 'full')
        ->assertForbidden();

    Livewire::test(Settings::class, ['page' => 'features'])
        ->call('toggleModule', 'recruitment')
        ->assertForbidden();
});

it('renders the module and navigation setup routes', function (): void {
    $this->actingAs($this->admin);

    $this->withoutVite()
        ->get(route('admin.setup.modules'))
        ->assertOk()
        ->assertSee('Choose your modules');

    $this->withoutVite()
        ->get(route('admin.setup.navigation'))
        ->assertOk()
        ->assertSee('Customize navigation');
});

it('lets an admin choose a preset and save it', function (): void {
    $this->actingAs($this->admin);

    expect(app(ModuleFlags::class)->configured())->toBeFalse();

    Livewire::test(Modules::class)
        ->assertOk()
        ->assertSee('Choose your modules')
        ->assertSee('Full suite')
        ->call('applyPreset', 'full')
        ->call('save')
        ->assertRedirect(route('admin.setup.modules'));

    $flags = app(ModuleFlags::class);

    expect($flags->configured())->toBeTrue();

    foreach (HrModule::cases() as $module) {
        expect($flags->enabled($module))->toBeTrue("{$module->value} should be enabled");
    }
});

it('saves core as no optional modules', function (): void {
    $this->actingAs($this->admin);

    Livewire::test(Modules::class)
        ->call('applyPreset', 'core')
        ->call('save')
        ->assertRedirect(route('admin.setup.modules'));

    foreach (HrModule::cases() as $module) {
        expect(app(ModuleFlags::class)->enabled($module))->toBeFalse("{$module->value} should be disabled");
    }
});

it('turns off dependents when a prerequisite is turned off', function (): void {
    $this->actingAs($this->admin);

    Livewire::test(Modules::class)
        ->call('applyPreset', 'full')
        ->call('toggleModule', HrModule::Employment->value)
        ->assertSet('modules.employment', false)
        ->assertSet('modules.separation', false)
        ->assertSet('modules.retirement', false);
});

it('turns on prerequisites when a module is turned on', function (): void {
    $this->actingAs($this->admin);

    Livewire::test(Modules::class)
        ->call('applyPreset', 'core')
        ->call('toggleModule', HrModule::Separation->value)
        ->assertSet('modules.separation', true)
        ->assertSet('modules.employment', true);
});

it('applies the core default when installing without a module option', function (): void {
    $this->artisan('openhr:install', [
        '--sector' => 'Private',
        '--country' => 'PH',
        '--skip-statutory' => true,
    ])->assertExitCode(0);

    expect(Installation::get(Installation::KEY_MODULES_CONFIGURED_AT))->not->toBeNull();

    foreach (HrModule::cases() as $module) {
        expect(app(ModuleFlags::class)->enabled($module))->toBeFalse("{$module->value} should be off");
    }
});

it('applies a module option during installation', function (): void {
    $this->artisan('openhr:install', [
        '--sector' => 'Private',
        '--country' => 'PH',
        '--modules' => 'talent',
        '--skip-statutory' => true,
    ])->assertExitCode(0);

    $flags = app(ModuleFlags::class);

    expect($flags->enabled(HrModule::Recruitment))->toBeTrue()
        ->and($flags->enabled(HrModule::Employment))->toBeTrue()
        ->and($flags->enabled(HrModule::Separation))->toBeTrue()
        ->and($flags->enabled(HrModule::Performance))->toBeTrue()
        ->and($flags->enabled(HrModule::Learning))->toBeTrue()
        ->and($flags->enabled(HrModule::Compliance))->toBeFalse()
        ->and($flags->enabled(HrModule::Retirement))->toBeFalse();
});

it('accepts a comma-separated module list during installation', function (): void {
    $this->artisan('openhr:install', [
        '--sector' => 'Private',
        '--country' => 'PH',
        '--modules' => 'learning,performance',
        '--skip-statutory' => true,
    ])->assertExitCode(0);

    $flags = app(ModuleFlags::class);

    expect($flags->enabled(HrModule::Learning))->toBeTrue()
        ->and($flags->enabled(HrModule::Performance))->toBeTrue()
        ->and($flags->enabled(HrModule::Recruitment))->toBeFalse();
});

it('rejects an unknown module during installation', function (): void {
    $this->artisan('openhr:install', [
        '--sector' => 'Private',
        '--country' => 'PH',
        '--modules' => 'recruitment,nope',
        '--skip-statutory' => true,
    ])->assertExitCode(1);

    expect(Installation::installed())->toBeFalse();
});
