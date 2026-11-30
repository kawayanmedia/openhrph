<?php

use App\Enums\HrModule;
use App\Livewire\Admin\Dashboards\Main;
use App\Livewire\Admin\Metrics\Metric;
use App\Livewire\Admin\Support\Navigation;
use App\Livewire\Admin\Support\ResourceRegistry;
use App\Models\Company;
use App\Models\Group;
use App\Models\User;
use App\Support\Features\ModuleFlags;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->company = Company::factory()->create(['name' => 'Group Co']);

    app(TenantContext::class)->set($this->company->id);
});

it('narrows the menu to the modules a group may use', function (): void {
    $group = Group::factory()->create([
        'company_id' => $this->company->id,
        'permissions' => ['Employees' => true],
        'module_access' => ['performance' => true],
    ]);

    $user = User::factory()->forCompany($this->company)->create([
        'group_id' => $group->id,
        'owner' => false,
    ]);

    $this->actingAs($user);

    $labels = Navigation::sections()->pluck('label')->all();

    expect($labels)->toContain('Performance')
        ->and($labels)->not->toContain('Recruitment')
        ->and($labels)->not->toContain('Learning');
});

it('blocks direct urls for modules outside the group', function (): void {
    $group = Group::factory()->create([
        'company_id' => $this->company->id,
        'permissions' => ['Employees' => true],
        'module_access' => ['performance' => true],
    ]);

    $user = User::factory()->forCompany($this->company)->create([
        'group_id' => $group->id,
        'owner' => false,
    ]);

    $this->actingAs($user);

    expect(fn () => ResourceRegistry::resolve('job-requisition'))
        ->toThrow(NotFoundHttpException::class);

    expect(ResourceRegistry::resolve('performance-cycle'))->not->toBeNull();
});

it('keeps every enabled module for a group without an explicit list', function (): void {
    $group = Group::factory()->create([
        'company_id' => $this->company->id,
        'permissions' => ['Employees' => true],
        'module_access' => null,
    ]);

    $user = User::factory()->forCompany($this->company)->create([
        'group_id' => $group->id,
        'owner' => false,
    ]);

    $this->actingAs($user);

    expect(Navigation::sections()->pluck('label')->all())
        ->toContain('Recruitment', 'Performance', 'Learning');
});

it('lets an owner bypass group module restrictions', function (): void {
    $group = Group::factory()->create([
        'company_id' => $this->company->id,
        'permissions' => ['Employees' => true],
        'module_access' => ['performance' => true],
    ]);

    $owner = User::factory()->forCompany($this->company)->create([
        'group_id' => $group->id,
        'owner' => true,
    ]);

    $this->actingAs($owner);

    expect(Navigation::sections()->pluck('label')->all())
        ->toContain('Recruitment', 'Performance', 'Learning')
        ->and(ResourceRegistry::resolve('job-requisition'))->not->toBeNull();
});

it('still respects the installation switch for every group', function (): void {
    $group = Group::factory()->create([
        'company_id' => $this->company->id,
        'permissions' => ['Employees' => true],
        'module_access' => ['performance' => true],
    ]);

    $user = User::factory()->forCompany($this->company)->create([
        'group_id' => $group->id,
        'owner' => false,
    ]);

    $this->actingAs($user);

    app(ModuleFlags::class)->set(HrModule::Performance, false);

    expect(Navigation::sections()->pluck('label')->all())->not->toContain('Performance');
});

it('hides dashboard cards for a module the group cannot use', function (): void {
    $group = Group::factory()->create([
        'company_id' => $this->company->id,
        'permissions' => ['Employees' => true],
        'module_access' => ['performance' => true],
    ]);

    $user = User::factory()->forCompany($this->company)->create([
        'group_id' => $group->id,
        'owner' => false,
    ]);

    $this->actingAs($user);

    $metric = new class extends Metric
    {
        public function module(): ?HrModule
        {
            return HrModule::Recruitment;
        }

        public function calculate(Request $request): mixed
        {
            return 0;
        }
    };

    expect((new Main)->metricIsVisible($metric))->toBeFalse();

    app(ModuleFlags::class)->set(HrModule::Recruitment, false);

    $performance = new class extends Metric
    {
        public function module(): ?HrModule
        {
            return HrModule::Performance;
        }

        public function calculate(Request $request): mixed
        {
            return 0;
        }
    };

    expect((new Main)->metricIsVisible($performance))->toBeTrue();
});
