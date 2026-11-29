<?php

use App\Enums\HrModule;
use App\Livewire\Admin\Settings\Settings;
use App\Livewire\Admin\Support\Navigation;
use App\Livewire\Admin\Support\ResourceRegistry;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Support\Features\ModuleFlags;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->company = Company::factory()->create(['name' => 'Feature Flag Co']);

    app(TenantContext::class)->set($this->company->id);

    $this->admin = User::factory()->forCompany($this->company)->create([
        'owner' => true,
        'name' => 'Feature Admin',
    ]);

    $this->employee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'first_name' => 'Nena',
        'last_name' => 'Reyes',
    ]);

    $this->portalUser = User::factory()->forCompany($this->company)->create([
        'employee_id' => $this->employee->id,
        'email' => 'nena.reyes@example.com',
    ]);
});

/**
 * @return array<int, string>
 */
function featureNavLabels(): array
{
    return Navigation::sections()->pluck('label')->all();
}

/**
 * @return array<int, string>
 */
function featureNavItemLabels(): array
{
    return Navigation::sections()
        ->flatMap(function (array $section): array {
            $labels = collect($section['items'])->pluck('label');

            foreach ($section['groups'] as $group) {
                $labels = $labels->merge(collect($group['items'])->pluck('label'));
            }

            return $labels->merge(collect($section['trailing'])->pluck('label'))->all();
        })
        ->filter()
        ->values()
        ->all();
}

it('enables every HR module by default', function (): void {
    $flags = app(ModuleFlags::class);

    foreach (HrModule::cases() as $module) {
        expect($flags->enabled($module))->toBeTrue("The {$module->value} module should default to enabled.");
    }
});

it('maps the module resources to their owning module', function (): void {
    expect(ResourceRegistry::find('job-requisition')::$module)->toBe(HrModule::Recruitment)
        ->and(ResourceRegistry::find('training-course')::$module)->toBe(HrModule::Learning)
        ->and(ResourceRegistry::find('performance-cycle')::$module)->toBe(HrModule::Performance)
        ->and(ResourceRegistry::find('retirement-case')::$module)->toBe(HrModule::Retirement)
        ->and(ResourceRegistry::find('compliance-rule')::$module)->toBe(HrModule::Compliance)
        ->and(ResourceRegistry::find('employee')::$module)->toBeNull();
});

it('shows every HR module section in the admin menu while enabled', function (): void {
    $this->actingAs($this->admin);

    $labels = featureNavLabels();

    foreach (HrModule::cases() as $module) {
        expect($labels)->toContain($module->menuSection());
    }
});

it('hides a disabled module from the admin menu and blocks its admin screens', function (): void {
    $this->actingAs($this->admin);

    app(ModuleFlags::class)->set(HrModule::Recruitment, false);

    expect(featureNavLabels())->not->toContain('Recruitment')
        ->and(featureNavLabels())->toContain('Performance')
        ->and(featureNavItemLabels())->not->toContain('Job Vacancy');

    $this->withoutVite()
        ->get(route('admin.resource.index', ['resource' => 'job-requisition']))
        ->assertNotFound();

    $this->withoutVite()
        ->get(route('admin.resource.index', ['resource' => 'performance-cycle']))
        ->assertOk();
});

it('toggles a module from the settings features page', function (): void {
    $this->actingAs($this->admin);

    Livewire::test(Settings::class, ['page' => 'features'])
        ->assertOk()
        ->assertSee('Recruitment')
        ->call('toggleModule', 'recruitment')
        ->assertSee('Disabled');

    expect(app(ModuleFlags::class)->enabled(HrModule::Recruitment))->toBeFalse();

    Livewire::test(Settings::class, ['page' => 'features'])
        ->call('toggleModule', 'recruitment')
        ->assertSee('Enabled');

    expect(app(ModuleFlags::class)->enabled(HrModule::Recruitment))->toBeTrue();
});

it('blocks the employee portal pages of a disabled module', function (): void {
    app(ModuleFlags::class)->set(HrModule::Performance, false);
    app(ModuleFlags::class)->set(HrModule::Learning, false);
    app(ModuleFlags::class)->set(HrModule::Recruitment, false);

    $this->actingAs($this->portalUser, 'portal');

    $this->get('/portal/performance')->assertNotFound();
    $this->get('/portal/training')->assertNotFound();
    $this->get('/job-vacancies')->assertNotFound();

    $this->get('/portal/dashboard')
        ->assertOk()
        ->assertDontSee('Job Opportunities')
        ->assertDontSee('Training');
});

it('toggles modules from the artisan command and reports the state', function (): void {
    $this->artisan('features:toggle', ['module' => 'learning', 'state' => 'disable'])
        ->assertSuccessful();

    expect(app(ModuleFlags::class)->enabled(HrModule::Learning))->toBeFalse();

    $this->artisan('features:toggle', ['module' => 'learning', 'state' => 'toggle'])
        ->assertSuccessful();

    expect(app(ModuleFlags::class)->enabled(HrModule::Learning))->toBeTrue();

    $this->artisan('features:toggle', ['module' => 'learning', 'state' => 'reset'])
        ->assertSuccessful();

    expect(app(ModuleFlags::class)->enabled(HrModule::Learning))->toBeTrue();

    $this->artisan('features:toggle', ['module' => 'not-a-module'])->assertFailed();
    $this->artisan('features:toggle', ['module' => 'learning', 'state' => 'explode'])->assertFailed();
    $this->artisan('features:list')->assertSuccessful();
});

it('disables a module from the environment and locks it against runtime toggles', function (): void {
    $this->actingAs($this->admin);

    config(['features.disabled' => ['recruitment']]);

    $flags = app(ModuleFlags::class);

    expect($flags->enabled(HrModule::Recruitment))->toBeFalse()
        ->and($flags->locked(HrModule::Recruitment))->toBeTrue()
        ->and(featureNavLabels())->not->toContain('Recruitment');

    // The switch is disabled and clicking it leaves the pinned state alone.
    Livewire::test(Settings::class, ['page' => 'features'])
        ->assertSee('Set by .env')
        ->call('toggleModule', 'recruitment')
        ->assertSee('Disabled');

    $this->withoutVite()
        ->get(route('admin.resource.index', ['resource' => 'job-requisition']))
        ->assertNotFound();

    config(['features.disabled' => []]);

    expect($flags->enabled(HrModule::Recruitment))->toBeTrue();
});

it('enables a module from the environment even when storage disabled it', function (): void {
    $flags = app(ModuleFlags::class);

    $flags->set(HrModule::Learning, false);

    config(['features.enabled' => ['learning']]);

    expect($flags->enabled(HrModule::Learning))->toBeTrue();

    config(['features.disabled' => ['learning'], 'features.enabled' => ['learning']]);

    expect($flags->enabled(HrModule::Learning))->toBeFalse();
});

it('refuses to toggle a module pinned by the environment', function (): void {
    config(['features.disabled' => ['compliance']]);

    $this->artisan('features:toggle', ['module' => 'compliance', 'state' => 'enable'])
        ->assertFailed();

    expect(app(ModuleFlags::class)->enabled(HrModule::Compliance))->toBeFalse();

    $this->artisan('features:list')
        ->expectsOutputToContain('.env')
        ->assertSuccessful();
});
