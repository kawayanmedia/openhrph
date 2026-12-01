<?php

use App\Enums\HrModule;
use App\Livewire\Admin\Support\Navigation;
use App\Models\AdminNavPin;
use App\Models\Company;
use App\Models\User;
use App\Services\Search\GlobalSearchService;
use App\Support\Features\ModuleFlags;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->company = Company::factory()->create(['name' => 'Nav Co']);

    app(TenantContext::class)->set($this->company->id);

    $this->admin = User::factory()->forCompany($this->company)->create([
        'owner' => true,
    ]);

    $this->actingAs($this->admin);
});

/**
 * @return array<int, string>
 */
function navigationItemLabels(): array
{
    return collect(Navigation::flatten())->pluck('label')->all();
}

it('drops a section heading when every item inside it is hidden', function (): void {
    expect(Navigation::sections()->pluck('label')->all())->toContain('Learning');

    app(ModuleFlags::class)->set(HrModule::Learning, false);

    expect(Navigation::sections()->pluck('label')->all())->not->toContain('Learning');
});

it('hides menu entries per company without changing module state', function (): void {
    $this->company->hidden_menu = ['holiday' => true];
    $this->company->save();

    expect(navigationItemLabels())->not->toContain('Holiday')
        ->and(app(ModuleFlags::class)->enabled(HrModule::Learning))->toBeTrue();

    $other = Company::factory()->create(['name' => 'Other Co']);

    app(TenantContext::class)->set($other->id);

    expect(navigationItemLabels())->toContain('Holiday');
});

it('offers the company menu checklist on the company form', function (): void {
    $this->withoutVite()
        ->get(route('admin.resource.edit', ['resource' => 'company', 'resourceId' => $this->company->id]))
        ->assertOk()
        ->assertSee('Hidden menu items');
});

it('hides a whole core section per company', function (): void {
    expect(Navigation::hideableItems())->toHaveKey('time-and-attendance');

    $this->company->hidden_menu = ['time-and-attendance' => true];
    $this->company->save();

    expect(Navigation::sections()->pluck('label')->all())->not->toContain('Time and Attendance');
});

it('hides link entries per company using the same key as the checklist', function (): void {
    expect(Navigation::hideableItems())->toHaveKey('settings/general');

    $this->company->hidden_menu = ['settings/general' => true];
    $this->company->save();

    expect(navigationItemLabels())->not->toContain('General Settings')
        ->and(Navigation::hideableItems())->toHaveKey('settings/general');
});

it('still lists a company-hidden entry so it can be shown again', function (): void {
    $this->company->hidden_menu = ['holiday' => true];
    $this->company->save();

    expect(Navigation::hideableItems())->toHaveKey('holiday');
});

it('resolves pinned menu entries and drops invalid pins', function (): void {
    $key = array_key_first(Navigation::flatten());

    AdminNavPin::create([
        'company_id' => $this->company->id,
        'user_id' => $this->admin->getKey(),
        'item_key' => $key,
        'sort_order' => 1,
    ]);

    expect(Navigation::pins()->pluck('key')->all())->toBe([$key]);

    AdminNavPin::query()->where('item_key', $key)->update(['item_key' => 'job-requisition']);

    expect(array_keys(Navigation::flatten()))->toContain('job-requisition');
    expect(Navigation::pins()->pluck('key')->all())->toBe(['job-requisition']);

    app(ModuleFlags::class)->set(HrModule::Recruitment, false);

    expect(Navigation::pins())->toBeEmpty();
});

it('keeps pins private per user and company', function (): void {
    $key = array_key_first(Navigation::flatten());

    AdminNavPin::create([
        'company_id' => $this->company->id,
        'user_id' => $this->admin->getKey(),
        'item_key' => $key,
    ]);

    $colleague = User::factory()->forCompany($this->company)->create(['owner' => true]);

    $this->actingAs($colleague);

    expect(Navigation::pins())->toBeEmpty();
});

it('removes disabled modules from the command palette', function (): void {
    $service = app(GlobalSearchService::class);

    $labels = collect($service->search($this->admin, 'requisition')->flatten(1))->pluck('label');

    expect($labels)->toContain('Requisitions');

    app(ModuleFlags::class)->set(HrModule::Recruitment, false);

    $labels = collect($service->search($this->admin, 'requisition')->flatten(1))->pluck('label');

    expect($labels)->not->toContain('Requisitions');
});

it('keeps personal and record quick actions in the palette', function (): void {
    $service = app(GlobalSearchService::class);

    $labels = collect($service->search($this->admin, 'create')->flatten(1))->pluck('label');
    expect($labels)->toContain('Create company');

    $labels = collect($service->search($this->admin, 'customize')->flatten(1))->pluck('label');
    expect($labels)->toContain('Customize navigation');
});
